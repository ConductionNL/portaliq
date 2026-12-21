<?php

/**
 * Unit tests for SiteShellTheme's fail-quiet paths.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalThemeResolverInterface;
use OCA\Portaliq\Service\SiteShellTheme;
use OCA\Portaliq\Service\Theme\PortalThemeParents;
use OCP\IRequest;
use OCP\IURLGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * A theme resolver that fails mid-way degrades each answer to its empty
 * form instead of breaking the page.
 */
#[CoversClass(SiteShellTheme::class)]
#[UsesClass(PortalThemeParents::class)]
class SiteShellThemeTest extends TestCase {

	/** @var PortalThemeResolverInterface&MockObject */
	private PortalThemeResolverInterface $themes;

	/** @var IURLGenerator&MockObject */
	private IURLGenerator $urls;

	/**
	 * A resolver serving a portal on theme `zuiddrecht`.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->themes = $this->createMock(PortalThemeResolverInterface::class);
		$this->urls   = $this->createMock(IURLGenerator::class);
	}//end setUp()

	/**
	 * The theme over a portal on `zuiddrecht`.
	 *
	 * @return SiteShellTheme
	 */
	private function theme(): SiteShellTheme {
		$portals = $this->createMock(PortalResolverInterface::class);
		$portals->method('resolve')->willReturn(['slug' => 'zuiddrecht', 'theme' => 'zuiddrecht']);

		return new SiteShellTheme(
			request: $this->createMock(IRequest::class),
			portalResolver: $portals,
			themeResolver: $this->themes,
			urlGenerator: $this->urls,
			slug: 'zuiddrecht'
		);
	}//end theme()

	/**
	 * A resolver that fails while listing the shipped sheets gives no sheets at all.
	 *
	 * @return void
	 */
	public function testAFailingShippedListGivesNoAppSheets(): void {
		$this->themes->method('stylesheetFor')->willReturn('tokens/zuiddrecht');
		$this->themes->expects($this->once())->method('shippedStylesheets')->willThrowException(new RuntimeException('theme app gone'));

		$this->assertSame(
			['bridge' => '', 'fonts' => '', 'dark' => '', 'logoInverse' => '', 'emblem' => '', 'emblemGrey' => '', 'emblemInverse' => ''],
			$this->theme()->appSheets()
		);
	}//end testAFailingShippedListGivesNoAppSheets()

	/**
	 * A set whose tokens cannot be read is skipped; the parent that declares
	 * a hero ground still makes it `own`, and none at all is `primary`.
	 *
	 * @return void
	 */
	public function testAnUnreadableSetIsSkippedForTheHeroGround(): void {
		$this->themes->method('stylesheetFor')->willReturnCallback(static fn (string $theme): string => 'tokens/' . $theme);
		$this->themes->method('catalogue')->willReturn([
			['id' => 'zuiddrecht', 'extends' => 'rijkshuisstijl'],
			['id' => 'rijkshuisstijl'],
		]);
		$this->themes->method('tokenValuesFor')->willReturnCallback(
			static function (string $theme): array {
				if ($theme === 'zuiddrecht') {
					throw new RuntimeException('unreadable');
				}

				return ['--nldesign-hero-background-color' => '#fff'];
			}
		);

		$this->assertSame('own', $this->theme()->heroGround());
	}//end testAnUnreadableSetIsSkippedForTheHeroGround()

	/**
	 * Every set failing to read draws the band in the primary colour.
	 *
	 * @return void
	 */
	public function testEverySetFailingIsPrimary(): void {
		$this->themes->method('stylesheetFor')->willReturn('tokens/zuiddrecht');
		$this->themes->method('catalogue')->willReturn([]);
		$this->themes->expects($this->once())->method('tokenValuesFor')->with('zuiddrecht')->willThrowException(new RuntimeException('unreadable'));

		$this->assertSame('primary', $this->theme()->heroGround());
	}//end testEverySetFailingIsPrimary()

	/**
	 * A stylesheet path with no file name names no theme, so no logo is asked for.
	 *
	 * @return void
	 */
	public function testAStylesheetWithoutANameHasNoLogo(): void {
		$this->themes->method('stylesheetFor')->willReturn('/');
		$this->themes->expects($this->never())->method('logoFileFor');

		$this->assertSame('', $this->theme()->logoUrl());
	}//end testAStylesheetWithoutANameHasNoLogo()

	/**
	 * A resolver that fails while finding the logo file gives no logo.
	 *
	 * @return void
	 */
	public function testAFailingLogoLookupGivesNoLogo(): void {
		$this->themes->method('stylesheetFor')->willReturn('tokens/zuiddrecht');
		$this->themes->expects($this->once())->method('logoFileFor')->with('zuiddrecht', 'dark')->willThrowException(new RuntimeException('no logo'));
		$this->urls->expects($this->never())->method('linkTo');

		$this->assertSame('', $this->theme()->logoUrl(variant: 'dark'));
	}//end testAFailingLogoLookupGivesNoLogo()
}//end class
