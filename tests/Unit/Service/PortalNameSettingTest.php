<?php

/**
 * The portal's name is read from the app config and filled from an installed site only when none is set.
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
 *
 * @spec openspec/specs/portal-name/spec.md#requirement-the-portal-has-a-name-other-apps-can-read
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalNameSetting;
use OCP\IAppConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-name/spec.md#requirement-an-installed-site-names-the-portal-when-none-is-set
 */
#[CoversClass(PortalNameSetting::class)]
class PortalNameSettingTest extends TestCase {

	/**
	 * An app config that holds the one value and records what is written.
	 *
	 * @param string $stored The name already in the config.
	 *
	 * @return IAppConfig&\PHPUnit\Framework\MockObject\MockObject The config.
	 */
	private function config(string $stored): IAppConfig {
		$config = $this->createMock(originalClassName: IAppConfig::class);
		$config->method('getValueString')->willReturn($stored);

		return $config;
	}//end config()

	/**
	 * The name is the stored value without surrounding spaces; nothing stored means no name.
	 *
	 * @return void
	 */
	public function testTheNameIsTheTrimmedStoredValueAndEmptyWhenUnset(): void {
		$this->assertSame(expected: 'Mijn Zuiddrecht', actual: (new PortalNameSetting(appConfig: $this->config(stored: "  Mijn Zuiddrecht \n")))->name());
		$this->assertSame(expected: '', actual: (new PortalNameSetting(appConfig: $this->config(stored: '')))->name());
	}//end testTheNameIsTheTrimmedStoredValueAndEmptyWhenUnset()

	/**
	 * An installed site names the portal after its account label when no name is set.
	 *
	 * @return void
	 */
	public function testFillFromNamesThePortalAfterTheAccountLabelWhenNoneIsSet(): void {
		$config = $this->config(stored: '');
		$config->expects($this->once())->method('setValueString')->with('portaliq', 'portalName', 'Mijn Zuiddrecht');

		(new PortalNameSetting(appConfig: $config))->fillFrom(portal: ['accountLabel' => ' Mijn Zuiddrecht ']);
	}//end testFillFromNamesThePortalAfterTheAccountLabelWhenNoneIsSet()

	/**
	 * A name an administrator already set stays.
	 *
	 * @return void
	 */
	public function testFillFromLeavesANameThatIsAlreadySet(): void {
		$config = $this->config(stored: 'Loket Zuiddrecht');
		$config->expects($this->never())->method('setValueString');

		(new PortalNameSetting(appConfig: $config))->fillFrom(portal: ['accountLabel' => 'Mijn Zuiddrecht']);
	}//end testFillFromLeavesANameThatIsAlreadySet()

	/**
	 * A portal without an account label gives nothing to name the portal after.
	 *
	 * @return void
	 */
	public function testFillFromWritesNothingWithoutAnAccountLabel(): void {
		$config = $this->config(stored: '');
		$config->expects($this->never())->method('setValueString');
		$setting = new PortalNameSetting(appConfig: $config);

		$setting->fillFrom(portal: []);
		$setting->fillFrom(portal: ['accountLabel' => '   ']);
	}//end testFillFromWritesNothingWithoutAnAccountLabel()
}//end class
