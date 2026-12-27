<?php

/**
 * Environment Users Consent Test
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

use InvalidArgumentException;
use OCA\Portaliq\Service\EnvironmentUsersConsent;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

/**
 * The per-environment consent: off by default, stored under the environment's own key.
 */
class EnvironmentUsersConsentTest extends TestCase {
	public function testOffByDefault(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->once())->method('getValueBool')
			->with('portaliq', 'environmentUsersConsent.noorderwaard', false)
			->willReturn(false);

		$this->assertFalse((new EnvironmentUsersConsent(config: $config))->allows('noorderwaard'));
	}

	public function testAllowsWhenStaffTurnedItOn(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueBool')->willReturn(true);

		$this->assertTrue((new EnvironmentUsersConsent(config: $config))->allows('noorderwaard'));
	}

	public function testAnEmptyEnvironmentNeverAllows(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->never())->method('getValueBool');

		$this->assertFalse((new EnvironmentUsersConsent(config: $config))->allows(' '));
	}

	public function testSetStoresUnderTheEnvironmentsKey(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->once())->method('setValueBool')->with('portaliq', 'environmentUsersConsent.westerbrug', true);

		(new EnvironmentUsersConsent(config: $config))->set('westerbrug', true);
	}

	public function testSetRefusesAnEmptyEnvironment(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->never())->method('setValueBool');

		$this->expectException(InvalidArgumentException::class);
		(new EnvironmentUsersConsent(config: $config))->set('', true);
	}

	public function testTheEnvironmentOfAClientIsSetByStaff(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->with('portaliq', 'clientEnvironment.noorderwaard', '')->willReturn(' noorderwaard-prod ');

		$this->assertSame('noorderwaard-prod', (new EnvironmentUsersConsent(config: $config))->environmentOf('noorderwaard'));
	}

	public function testAClientWithoutOrganisationHasNoEnvironment(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->never())->method('getValueString');

		$this->assertSame('', (new EnvironmentUsersConsent(config: $config))->environmentOf(''));
	}
}
