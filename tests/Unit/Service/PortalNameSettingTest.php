<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-name/spec.md#requirement-the-portal-has-a-name-other-apps-can-read
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalNameSetting;
use OCP\IAppConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The portal's name is read under `portalName`, and an installed site fills it only when none is set.
 */
#[CoversClass(PortalNameSetting::class)]
class PortalNameSettingTest extends TestCase {

	/**
	 * The app config double.
	 *
	 * @var IAppConfig&MockObject
	 */
	private IAppConfig&MockObject $appConfig;

	/**
	 * Build the double fresh for each test.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->appConfig = $this->createMock(IAppConfig::class);
	}//end setUp()

	/**
	 * The name is read from the portaliq app config under `portalName`, with an empty default.
	 *
	 * @return void
	 */
	public function testTheNameIsReadUnderTheSharedKey(): void {
		$this->appConfig->expects($this->once())
			->method('getValueString')
			->with('portaliq', 'portalName', '')
			->willReturn('Mijn Zuiddrecht');

		$this->assertSame('Mijn Zuiddrecht', (new PortalNameSetting($this->appConfig))->name());
	}//end testTheNameIsReadUnderTheSharedKey()

	/**
	 * Surrounding white space is not part of the name, and a blank value means no name.
	 *
	 * @return void
	 */
	public function testTheNameIsTrimmedAndBlankMeansNoName(): void {
		$this->appConfig->method('getValueString')->willReturnOnConsecutiveCalls('  Loket Zuiddrecht ', '   ');
		$setting = new PortalNameSetting($this->appConfig);

		$this->assertSame('Loket Zuiddrecht', $setting->name());
		$this->assertSame('', $setting->name());
	}//end testTheNameIsTrimmedAndBlankMeansNoName()

	/**
	 * With no name set, a portal's account label becomes the name.
	 *
	 * @return void
	 */
	public function testFillFromNamesThePortalWhenNoneIsSet(): void {
		$this->appConfig->method('getValueString')->willReturn('');
		$this->appConfig->expects($this->once())
			->method('setValueString')
			->with('portaliq', 'portalName', 'Mijn Zuiddrecht');

		(new PortalNameSetting($this->appConfig))->fillFrom(['accountLabel' => ' Mijn Zuiddrecht ']);
	}//end testFillFromNamesThePortalWhenNoneIsSet()

	/**
	 * A name an administrator already set stays.
	 *
	 * @return void
	 */
	public function testFillFromLeavesAnAdministratorsName(): void {
		$this->appConfig->method('getValueString')->willReturn('Loket Zuiddrecht');
		$this->appConfig->expects($this->never())->method('setValueString');

		(new PortalNameSetting($this->appConfig))->fillFrom(['accountLabel' => 'Mijn Zuiddrecht']);
	}//end testFillFromLeavesAnAdministratorsName()

	/**
	 * A portal without a usable account label sets no name.
	 *
	 * @return void
	 */
	public function testFillFromIgnoresAMissingOrBlankLabel(): void {
		$this->appConfig->method('getValueString')->willReturn('');
		$this->appConfig->expects($this->never())->method('setValueString');
		$setting = new PortalNameSetting($this->appConfig);

		$setting->fillFrom([]);
		$setting->fillFrom(['accountLabel' => '   ']);
	}//end testFillFromIgnoresAMissingOrBlankLabel()
}//end class
