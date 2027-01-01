<?php

/**
 * PersonalDetailsFilterTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Assistant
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

namespace OCA\Portaliq\Tests\Unit\Service\Assistant;

use OCA\Portaliq\Service\Assistant\PersonalDetailsFilter;
use PHPUnit\Framework\TestCase;

/**
 * What the public assistant removes from a visitor's question before it is
 * sent on: e-mail addresses, Dutch phone numbers and numbers that pass the
 * BSN eleven test.
 *
 * @spec openspec/specs/portal-public-assistant/spec.md
 */
class PersonalDetailsFilterTest extends TestCase {

	/**
	 * An e-mail address is replaced and reported.
	 *
	 * @return void
	 */
	public function testAnEmailAddressIsRemoved(): void {
		$this->assertSame(
			['text' => 'Mail me at [removed] please', 'removed' => true],
			(new PersonalDetailsFilter())->strip('Mail me at Jan.de-Vries+gemeente@Example.NL please')
		);
	}//end testAnEmailAddressIsRemoved()


	/**
	 * Dutch phone numbers in their usual spellings are replaced.
	 *
	 * @return void
	 */
	public function testDutchPhoneNumbersAreRemoved(): void {
		$filter = new PersonalDetailsFilter();
		foreach (['0612345678', '06-12345678', '+31 6 12345678', '0031 20 1234567', '+31 (0)20 123 45 67'] as $number) {
			$this->assertSame(['text' => 'Bel [removed].', 'removed' => true], $filter->strip('Bel ' . $number . '.'), $number);
		}
	}//end testDutchPhoneNumbersAreRemoved()


	/**
	 * A nine-digit number is removed only when it passes the eleven test, so
	 * an ordinary reference number stays.
	 *
	 * @return void
	 */
	public function testOnlyANumberThatPassesTheElevenTestIsRemoved(): void {
		$filter = new PersonalDetailsFilter();

		$this->assertSame(['text' => 'Mijn BSN is [removed].', 'removed' => true], $filter->strip('Mijn BSN is 111222333.'));
		$this->assertSame(['text' => 'Mijn BSN is [removed].', 'removed' => true], $filter->strip('Mijn BSN is 111.222.333.'));
		$this->assertSame(['text' => 'Zaak 123456789 loopt', 'removed' => false], $filter->strip('Zaak 123456789 loopt'));
		$this->assertSame(['text' => 'Zaak 1112223334 loopt', 'removed' => false], $filter->strip('Zaak 1112223334 loopt'));
	}//end testOnlyANumberThatPassesTheElevenTestIsRemoved()


	/**
	 * A question without personal details comes back unchanged.
	 *
	 * @return void
	 */
	public function testAQuestionWithoutPersonalDetailsIsUnchanged(): void {
		$this->assertSame(
			['text' => 'Wanneer wordt het grofvuil opgehaald in 2027?', 'removed' => false],
			(new PersonalDetailsFilter())->strip('Wanneer wordt het grofvuil opgehaald in 2027?')
		);
	}//end testAQuestionWithoutPersonalDetailsIsUnchanged()


	/**
	 * The eleven test: nine digits, weights 9 to 2 and -1, a non-zero sum
	 * divisible by eleven.
	 *
	 * @return void
	 */
	public function testTheElevenTest(): void {
		$filter = new PersonalDetailsFilter();

		$this->assertTrue($filter->passesElevenTest('111222333'));
		$this->assertTrue($filter->passesElevenTest('123456782'));
		$this->assertFalse($filter->passesElevenTest('123456789'));
		$this->assertFalse($filter->passesElevenTest('000000000'));
		$this->assertFalse($filter->passesElevenTest('11122233'));
		$this->assertFalse($filter->passesElevenTest('11122233a'));
	}//end testTheElevenTest()
}//end class
