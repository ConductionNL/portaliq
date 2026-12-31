<?php

/**
 * Tests for ExampleSitePortalBinding.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\ExampleSite
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/example-site/spec.md#requirement-an-example-portal-may-bind-the-instances-default-organisation
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSitePortalBinding;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * An example portal binds the instance's default organisation and the logo the app ships.
 */
class ExampleSitePortalBindingTest extends TestCase {

	public function testTheDefaultOrganisationReplacesTheDeclaredOne(): void {
		$site = $this->binding(slug: 'default-organisation')->bound(site: $this->site(['organisation' => 'kvk', 'bindsDefaultOrganisation' => true]));

		$this->assertSame('default-organisation', $site['portal']['organisation']);
		$this->assertArrayNotHasKey('bindsDefaultOrganisation', $site['portal']);
	}//end testTheDefaultOrganisationReplacesTheDeclaredOne()

	public function testWithoutTheFlagTheOrganisationStays(): void {
		$site = $this->binding(slug: 'default-organisation')->bound(site: $this->site(['organisation' => 'zuiddrecht']));

		$this->assertSame('zuiddrecht', $site['portal']['organisation']);
	}//end testWithoutTheFlagTheOrganisationStays()

	/**
	 * Without a default organisation the portal keeps its declaration, and the warning names why.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#scenario-without-a-default-organisation-the-declaration-stays
	 */
	public function testAnUnresolvedDefaultKeepsTheDeclaredOrganisation(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with(
			$this->stringContains('keeps its declared organisation'),
			$this->equalTo(['reason' => 'no OpenRegister'])
		);

		$site = $this->binding(slug: null, logger: $logger)->bound(site: $this->site(['organisation' => 'kvk', 'bindsDefaultOrganisation' => true]));

		$this->assertSame('kvk', $site['portal']['organisation']);
		$this->assertArrayNotHasKey('bindsDefaultOrganisation', $site['portal']);
	}//end testAnUnresolvedDefaultKeepsTheDeclaredOrganisation()

	public function testASiteWithoutAPortalComesBackUnchanged(): void {
		$site = ['slug' => 'kvk', 'portal' => 'not a map'];

		$this->assertSame($site, $this->binding(slug: 'default-organisation')->bound(site: $site));
		$this->assertSame(['slug' => 'kvk'], $this->binding(slug: 'default-organisation')->bound(site: ['slug' => 'kvk']));
	}//end testASiteWithoutAPortalComesBackUnchanged()

	public function testALogoAssetBecomesTheLogoAddress(): void {
		$site = $this->binding(slug: 'default-organisation')->bound(site: $this->site(['logoAsset' => 'example-sites/kvk-logo.svg']));

		$this->assertSame('/custom_apps/portaliq/img/example-sites/kvk-logo.svg', $site['portal']['logo']);
		$this->assertArrayNotHasKey('logoAsset', $site['portal']);
	}//end testALogoAssetBecomesTheLogoAddress()

	public function testALightLogoAssetBecomesTheLightLogoAddress(): void {
		$site = $this->binding(slug: 'default-organisation')->bound(site: $this->site(['logoInverseAsset' => 'example-sites/kvk-logo-light.svg']));

		$this->assertSame('/custom_apps/portaliq/img/example-sites/kvk-logo-light.svg', $site['portal']['logoInverse']);
		$this->assertArrayNotHasKey('logoInverseAsset', $site['portal']);
	}//end testALightLogoAssetBecomesTheLightLogoAddress()

	public function testADeclaredLogoWinsOverTheAsset(): void {
		$site = $this->binding(slug: 'default-organisation')->bound(site: $this->site(['logo' => 'media:own', 'logoAsset' => 'example-sites/kvk-logo.svg']));

		$this->assertSame('media:own', $site['portal']['logo']);
	}//end testADeclaredLogoWinsOverTheAsset()

	public function testAnAssetOutsideImgOrMissingWritesNoLogo(): void {
		$binding = $this->binding(slug: 'default-organisation');

		$this->assertArrayNotHasKey('logo', $binding->bound(site: $this->site(['logoAsset' => '../appinfo/info.xml']))['portal']);
		$this->assertArrayNotHasKey('logo', $binding->bound(site: $this->site(['logoAsset' => 'example-sites/missing.svg']))['portal']);
	}//end testAnAssetOutsideImgOrMissingWritesNoLogo()

	public function testTheShippedKvkSiteDeclaresBoth(): void {
		$site = json_decode((string) file_get_contents(__DIR__ . '/../../../../lib/Settings/sites/mijn-kvk.json'), true);

		$this->assertTrue($site['portal']['bindsDefaultOrganisation']);
		$this->assertSame('example-sites/kvk-logo.svg', $site['portal']['logoAsset']);
		$this->assertFileExists(__DIR__ . '/../../../../img/' . $site['portal']['logoAsset']);
	}//end testTheShippedKvkSiteDeclaresBoth()

	/**
	 * A declaration with this portal.
	 *
	 * @param array<string, mixed> $portal The portal keys besides the slug.
	 *
	 * @return array<string, mixed>
	 */
	private function site(array $portal): array {
		return ['id' => 'demo', 'portal' => (['slug' => 'demo'] + $portal)];
	}//end site()

	/**
	 * A binding on an instance whose default organisation has this slug.
	 *
	 * @param string|null          $slug   The slug, or null when OpenRegister cannot name one.
	 * @param LoggerInterface|null $logger The logger.
	 *
	 * @return ExampleSitePortalBinding
	 */
	private function binding(?string $slug, ?LoggerInterface $logger=null): ExampleSitePortalBinding {
		$container = $this->createMock(ContainerInterface::class);
		if ($slug === null) {
			$container->method('get')->willThrowException(new RuntimeException('no OpenRegister'));
		} else {
			$organisation = new class ($slug) {
				public function __construct(private string $slug) {
				}

				public function getSlug(): string {
					return $this->slug;
				}
			};
			$service = new class ($organisation) {
				public function __construct(private object $organisation) {
				}

				public function ensureDefaultOrganisation(): object {
					return $this->organisation;
				}
			};
			$container->method('get')->willReturn($service);
		}

		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('imagePath')->willReturnCallback(
			static function (string $app, string $image): string {
				if (in_array($image, ['example-sites/kvk-logo.svg', 'example-sites/kvk-logo-light.svg'], true) === false) {
					throw new RuntimeException('image not found');
				}

				return '/custom_apps/' . $app . '/img/' . $image;
			}
		);

		return new ExampleSitePortalBinding(container: $container, urls: $urls, logger: ($logger ?? $this->createMock(LoggerInterface::class)));
	}//end binding()
}//end class
