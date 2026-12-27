<?php

/**
 * Portaliq Example Site Setup Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;
use OCA\Portaliq\Service\ExampleSiteSetup;
use PHPUnit\Framework\TestCase;

/**
 * The setup wizard's example sites: the catalogue as cards (a site the
 * catalogue cannot find is left out) and what an install answers (unknown,
 * unavailable without OpenRegister, or installed with whether all arrived).
 *
 * @covers \OCA\Portaliq\Service\ExampleSiteSetup
 *
 * @spec openspec/specs/first-time-setup/spec.md
 */
class ExampleSiteSetupTest extends TestCase {

	private function setupOver(array $sites, array $report = ['available' => true, 'ok' => true]): ExampleSiteSetup {
		$catalogue = $this->createMock(ExampleSiteCatalogueInterface::class);
		$catalogue->method('ids')->willReturn(array_keys($sites));
		$catalogue->method('byId')->willReturnCallback(static fn (string $id): ?array => ($sites[$id] ?? null));
		$installer = $this->createMock(ExampleSiteInstallerInterface::class);
		$installer->method('install')->willReturn($report);

		return new ExampleSiteSetup($catalogue, $installer);
	}

	public function testTheChoicesAreTheCataloguedSitesUnderThePrefixAndAGhostIsLeftOut(): void {
		$setup = $this->setupOver(['zuid' => ['name' => 'Mijn Zuiddrecht', 'description' => 'A portal.'], 'plain' => [], 'ghost' => null]);

		$this->assertSame(
			[
				['id' => 'site:zuid', 'label' => 'Mijn Zuiddrecht', 'description' => 'A portal.', 'objectCount' => 0, 'icon' => 'Web'],
				['id' => 'site:plain', 'label' => 'plain', 'description' => '', 'objectCount' => 0, 'icon' => 'Web'],
			],
			$setup->choices('site:')
		);
	}//end testTheChoicesAreTheCataloguedSitesUnderThePrefixAndAGhostIsLeftOut()

	public function testAnUnknownSiteIsNotInstalled(): void {
		$this->assertSame(['status' => ExampleSiteSetup::UNKNOWN, 'ok' => false], $this->setupOver(['zuid' => []])->install('nope'));
	}//end testAnUnknownSiteIsNotInstalled()

	public function testWithoutOpenRegisterNothingIsInstalled(): void {
		$setup = $this->setupOver(['zuid' => []], ['available' => false, 'ok' => true]);

		$this->assertSame(['status' => ExampleSiteSetup::UNAVAILABLE, 'ok' => false], $setup->install('zuid'));
	}//end testWithoutOpenRegisterNothingIsInstalled()

	public function testAnInstalledSiteSaysWhetherEverythingArrived(): void {
		$this->assertSame(['status' => ExampleSiteSetup::INSTALLED, 'ok' => true], $this->setupOver(['zuid' => []])->install('zuid'));
		$this->assertSame(['status' => ExampleSiteSetup::INSTALLED, 'ok' => false], $this->setupOver(['zuid' => []], ['available' => true, 'ok' => false])->install('zuid'));
		$this->assertSame(['status' => ExampleSiteSetup::INSTALLED, 'ok' => false], $this->setupOver(['zuid' => []], ['available' => true])->install('zuid'));
	}//end testAnInstalledSiteSaysWhetherEverythingArrived()
}//end class
