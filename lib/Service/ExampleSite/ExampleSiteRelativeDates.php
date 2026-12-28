<?php

/**
 * Portaliq Example Site Relative Dates
 *
 * Turns the `{{date:-3}}` and `{{datetime:-21 09:00}}` placeholders of an
 * example site's news into real dates counted from the day the site is read,
 * so a demo never shows news from months ago.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\ExampleSite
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
 * @spec openspec/changes/relative-demo-dates/specs/example-site/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Resolves relative date placeholders inside a declaration.
 *
 * @spec openspec/changes/relative-demo-dates/specs/example-site/spec.md
 */
class ExampleSiteRelativeDates {
	private const PATTERN = '/^\{\{(?<kind>date|datetime):(?<days>[+-]?\d{1,4})(?: (?<hour>[01]\d|2[0-3]):(?<minute>[0-5]\d))?\}\}$/';

	/**
	 * Replace every placeholder string in a value, at any depth, with its date.
	 *
	 * A string that is not exactly a placeholder, or a placeholder that does not
	 * parse, is kept as it is.
	 *
	 * @param mixed             $value The declared value.
	 * @param DateTimeImmutable $today The day the placeholders count from.
	 *
	 * @return mixed The value with its placeholders resolved.
	 *
	 * @spec openspec/changes/relative-demo-dates/specs/example-site/spec.md
	 */
	public function resolve(mixed $value, DateTimeImmutable $today): mixed {
		if (is_array($value) === true) {
			return array_map(fn (mixed $item): mixed => $this->resolve(value: $item, today: $today), $value);
		}

		if (is_string($value) === false || preg_match(self::PATTERN, $value, $match) !== 1) {
			return $value;
		}

		return $this->dateFor(match: $match, placeholder: $value, today: $today);
	}//end resolve()

	/**
	 * The date one parsed placeholder stands for.
	 *
	 * @param array<int|string, string> $match       The placeholder's parts.
	 * @param string                    $placeholder The placeholder, kept when it names no time.
	 * @param DateTimeImmutable         $today       The day the placeholder counts from.
	 *
	 * @return string The date (Y-m-d) or the moment (ISO 8601).
	 *
	 * @spec openspec/changes/relative-demo-dates/specs/example-site/spec.md
	 */
	private function dateFor(array $match, string $placeholder, DateTimeImmutable $today): string {
		$day = $today->modify(sprintf('%+d days', (int)$match['days']));
		if ($match['kind'] === 'date') {
			return $day->format('Y-m-d');
		}

		if (($match['hour'] ?? '') === '') {
			return $placeholder;
		}

		return $day->setTime((int)$match['hour'], (int)$match['minute'])->format('c');
	}//end dateFor()

	/**
	 * Today in the municipality's own time zone.
	 *
	 * @param string|null $date A fixed day (Y-m-d) for a test; today when null.
	 *
	 * @return DateTimeImmutable
	 *
	 * @spec openspec/changes/relative-demo-dates/specs/example-site/spec.md
	 */
	public function today(?string $date=null): DateTimeImmutable {
		$zone = new DateTimeZone('Europe/Amsterdam');
		if ($date !== null) {
			return new DateTimeImmutable($date . ' 00:00:00', $zone);
		}

		return new DateTimeImmutable('today', $zone);
	}//end today()
}//end class
