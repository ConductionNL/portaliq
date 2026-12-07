<?php

/**
 * Portaliq Time And Amount (data-lookups-and-checks-in-forms)
 *
 * The two field types board FormFields draws under "Tijd en geld": a time
 * of day ("Hoe laat begint het?", 14:30) and an amount in euro (125,00).
 * Each reads what a resident types and gives the stored form, or null when
 * the answer is not one.
 *
 * @category Intake
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * Reads a time of day and an amount in euro as a resident types them.
 *
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
 */
class TimeAndAmount {
	/**
	 * The field type of a time of day.
	 *
	 * @var string
	 */
	public const TIME = 'time';

	/**
	 * The field type of an amount in euro.
	 *
	 * @var string
	 */
	public const AMOUNT = 'amount';

	/**
	 * A time as hours and minutes: "14:30", "9:05" or "14.30", stored as "14:30".
	 *
	 * @param mixed $value The answer.
	 *
	 * @return string|null The time as HH:MM, or null when it is not a time.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	public function timeOf(mixed $value): ?string {
		if (is_string($value) === false) {
			return null;
		}

		if (preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)$/', trim($value), $parts) !== 1) {
			return null;
		}

		return sprintf('%02d:%s', (int)$parts[1], $parts[2]);
	}//end timeOf()

	/**
	 * An amount in euro as a Dutch resident types it: "125", "125,00",
	 * "1.250,50" or "125.00", with or without the euro sign. Stored with a
	 * point and two decimals ("1250.50"). A negative amount is no amount.
	 *
	 * @param mixed $value The answer.
	 *
	 * @return string|null The amount, or null when it is not one.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	public function amountOf(mixed $value): ?string {
		if (is_int($value) === true || is_float($value) === true) {
			$value = (string)$value;
		}

		if (is_string($value) === false) {
			return null;
		}

		$text = trim(str_replace(['€', ' ', "\u{00A0}"], '', $value));
		if (preg_match('/^(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d{1,2}))?$/', $text, $parts) === 1) {
			$whole = str_replace('.', '', $parts[1]);
			return $this->twoDecimals(whole: $whole, cents: ($parts[2] ?? ''));
		}

		if (preg_match('/^(\d+)\.(\d{1,2})$/', $text, $parts) === 1) {
			return $this->twoDecimals(whole: $parts[1], cents: $parts[2]);
		}

		return null;
	}//end amountOf()

	/**
	 * The amount with a point and two decimals.
	 *
	 * @param string $whole The euros, digits only.
	 * @param string $cents The cents as typed: '', one or two digits.
	 *
	 * @return string
	 */
	private function twoDecimals(string $whole, string $cents): string {
		$euros = ltrim($whole, '0');
		if ($euros === '') {
			$euros = '0';
		}

		return $euros . '.' . str_pad($cents, 2, '0');
	}//end twoDecimals()
}//end class
