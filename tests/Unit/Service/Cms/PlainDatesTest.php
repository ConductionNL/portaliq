<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainDates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * site-honest-without-javascript: a stored date reads as a reader in the
 * document language writes it, and is never shifted to another day.
 *
 * @spec openspec/changes/archive/2026-11-28-site-honest-without-javascript/specs/site-without-javascript/spec.md#requirement-a-publication-can-be-read-without-javascript-req-shj-004
 */
class PlainDatesTest extends TestCase {

	/**
	 * Values that are no date read as an empty string.
	 *
	 * @param string $value The stored value.
	 *
	 * @return void
	 */
	#[DataProvider('notADate')]
	public function testAValueThatIsNoDateReadsAsEmpty(string $value): void {
		$this->assertSame('', (new PlainDates())->readable(value: $value, locale: 'nl'));
	}//end testAValueThatIsNoDateReadsAsEmpty()

	/**
	 * The values that are refused.
	 *
	 * @return array<string, array{string}>
	 */
	public static function notADate(): array {
		return [
			'empty'            => [''],
			'words'            => ['yesterday'],
			'day first'        => ['01-03-2026'],
			'month thirteen'   => ['2026-13-01'],
			'the 30th of Feb'  => ['2026-02-30'],
			'day zero'         => ['2026-03-00'],
		];
	}//end notADate()

	/**
	 * A Dutch reader gets the day, the month in words and the year.
	 *
	 * @return void
	 */
	public function testADutchReaderGetsTheMonthInWords(): void {
		$text = (new PlainDates())->readable(value: '2026-03-01', locale: 'nl_NL');

		$this->assertSame('1 maart 2026', $text);
	}//end testADutchReaderGetsTheMonthInWords()

	/**
	 * An English reader gets the month first.
	 *
	 * @return void
	 */
	public function testAnEnglishReaderGetsTheMonthFirst(): void {
		$text = (new PlainDates())->readable(value: '2026-03-01', locale: 'en_GB');

		$this->assertSame('March 1, 2026', $text);
	}//end testAnEnglishReaderGetsTheMonthFirst()

	/**
	 * Any locale that is not English reads Dutch.
	 *
	 * @return void
	 */
	public function testAnyOtherLocaleReadsDutch(): void {
		$this->assertSame('15 december 2026', (new PlainDates())->readable(value: '2026-12-15', locale: 'de'));
	}//end testAnyOtherLocaleReadsDutch()

	/**
	 * The calendar day is read as written: a late time or a zone offset does
	 * not move the publication to another day.
	 *
	 * @return void
	 */
	public function testTheTimeAndZoneNeverShiftTheDay(): void {
		$dates = new PlainDates();

		$this->assertSame('1 maart 2026', $dates->readable(value: '2026-03-01T23:59:59-11:00', locale: 'nl'));
		$this->assertSame('1 maart 2026', $dates->readable(value: '2026-03-01T00:00:00+14:00', locale: 'nl'));
		$this->assertSame('1 maart 2026', $dates->readable(value: '  2026-03-01  ', locale: 'nl'));
	}//end testTheTimeAndZoneNeverShiftTheDay()
}//end class
