<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Theme
 * @author   Conduction Development Team <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Theme;

use OCA\Portaliq\Kernel\Contracts\PortalThemeResolverInterface;
use OCA\Portaliq\Service\Theme\PortalHouseStyle;
use OCP\IConfig;
use PHPUnit\Framework\TestCase;

/**
 * A portal follows the instance's house style (portal-follows-the-house-style
 * REQ-PHS-001).
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-follows-the-instances-house-style-req-phs-001
 */
class PortalHouseStyleTest extends TestCase {

	/**
	 * The house style for a theme app whose active set is `$active`, with
	 * this app's switch at `$follow`. Sets in `$resolving` resolve.
	 *
	 * @param string   $active    The theme app's token_set.
	 * @param string   $follow    This app's theme_follows_house_style.
	 * @param string[] $resolving The sets the theme app offers.
	 *
	 * @return PortalHouseStyle
	 */
	private function houseStyle(string $active, string $follow='0', array $resolving=['kvk', 'rijkshuisstijl', 'vaartveld', 'nextcloud']): PortalHouseStyle {
		$resolver = $this->createMock(PortalThemeResolverInterface::class);
		$resolver->method('themeAppId')->willReturn('thematiq');
		$resolver->method('stylesheetFor')->willReturnCallback(
			static fn (string $theme): ?string => in_array($theme, $resolving, true) ? 'tokens/'.$theme : null
		);

		$config = $this->createMock(IConfig::class);
		$config->method('getAppValue')->willReturnCallback(
			static function (string $app, string $key, string $default) use ($active, $follow): string {
				if ($app === 'thematiq' && $key === 'token_set') {
					return $active;
				}

				if ($app === 'portaliq' && $key === 'theme_follows_house_style') {
					return $follow;
				}

				return $default;
			}
		);

		return new PortalHouseStyle(resolver: $resolver, config: $config);
	}//end houseStyle()

	/**
	 * A portal without a theme of its own wears the active set.
	 *
	 * @return void
	 */
	public function testAPortalWithoutAThemeWearsTheHouseStyle(): void {
		$portal = $this->houseStyle(active: 'rijkshuisstijl')->applyTo(portal: ['slug' => 'p', 'theme' => '', 'logo' => '/own.svg']);

		self::assertSame('rijkshuisstijl', $portal['theme']);
		// It named no set, so its own logo is its own identity and stays.
		self::assertSame('/own.svg', $portal['logo']);
	}//end testAPortalWithoutAThemeWearsTheHouseStyle()

	/**
	 * Without the switch, a portal's own theme wins.
	 *
	 * @return void
	 */
	public function testAPortalsOwnThemeWinsWithoutTheSwitch(): void {
		$own = ['slug' => 'mijn-kvk', 'theme' => 'kvk', 'logo' => '/kvk.svg', 'tokens' => ['x' => 'y']];

		self::assertSame($own, $this->houseStyle(active: 'rijkshuisstijl')->applyTo(portal: $own));
	}//end testAPortalsOwnThemeWinsWithoutTheSwitch()

	/**
	 * With the switch on, every portal follows, and its own brand gives way.
	 *
	 * @return void
	 */
	public function testTheSwitchMakesEveryPortalFollow(): void {
		$own = ['slug' => 'mijn-kvk', 'theme' => 'kvk', 'logo' => '/kvk.svg', 'favicon' => '/kvk.ico', 'tokens' => ['x' => 'y'], 'tokensDark' => ['x' => 'z'], 'title' => 'Mijn KVK'];

		$portal = $this->houseStyle(active: 'rijkshuisstijl', follow: '1')->applyTo(portal: $own);

		self::assertSame('rijkshuisstijl', $portal['theme']);
		self::assertArrayNotHasKey('logo', $portal);
		self::assertArrayNotHasKey('favicon', $portal);
		self::assertArrayNotHasKey('tokens', $portal);
		self::assertArrayNotHasKey('tokensDark', $portal);
		self::assertSame('Mijn KVK', $portal['title']);
	}//end testTheSwitchMakesEveryPortalFollow()

	/**
	 * A portal already on the active set keeps its own logo and tweaks.
	 *
	 * @return void
	 */
	public function testAPortalOnTheActiveSetKeepsItsOwnBrand(): void {
		$own = ['slug' => 'mijn-kvk', 'theme' => 'kvk', 'logo' => '/kvk.svg'];

		self::assertSame($own, $this->houseStyle(active: 'kvk', follow: '1')->applyTo(portal: $own));
	}//end testAPortalOnTheActiveSetKeepsItsOwnBrand()

	/**
	 * The stock set, an empty or an unresolvable one is no house style.
	 *
	 * @return void
	 */
	public function testNoHouseStyleLeavesThePortalAsItIs(): void {
		$own = ['slug' => 'p', 'theme' => 'kvk'];
		$bare = ['slug' => 'q', 'theme' => ''];

		foreach (['nextcloud', '', 'not-offered'] as $active) {
			$houseStyle = $this->houseStyle(active: $active, follow: '1');
			self::assertSame($own, $houseStyle->applyTo(portal: $own), $active);
			self::assertSame($bare, $houseStyle->applyTo(portal: $bare), $active);
			self::assertNull($houseStyle->activeSet(), $active);
		}
	}//end testNoHouseStyleLeavesThePortalAsItIs()

	/**
	 * No portal, no config, no theme app: nothing changes.
	 *
	 * @return void
	 */
	public function testNothingToFollowWithoutTheThemeApp(): void {
		self::assertNull($this->houseStyle(active: 'kvk')->applyTo(portal: null));

		$resolver = $this->createMock(PortalThemeResolverInterface::class);
		$resolver->method('themeAppId')->willReturn(null);
		self::assertSame(['theme' => ''], (new PortalHouseStyle(resolver: $resolver))->applyTo(portal: ['theme' => '']));
	}//end testNothingToFollowWithoutTheThemeApp()

}//end class
