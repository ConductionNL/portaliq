<?php

/**
 * AppointmentsProviderMethod
 *
 * Keeps a collection's `appointments: {label, provider}`: the appointments an
 * organisation marked for the person one record is about (dossiq's case
 * appointments). Shaped exactly like `documents` and `timeline`, so a
 * malformed declaration is dropped and no provider is ever called by a name
 * the contribution did not state (case-appointments-in-the-side-column).
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Normalises a collection's appointments declaration.
 *
 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-appointments-of-one-record
 */
class AppointmentsProviderMethod {

	/**
	 * The collection with a sound `appointments` key, or without the key.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-appointments-of-one-record
	 */
	public function normalise(array $collection): array {
		if (array_key_exists('appointments', $collection) === false) {
			return $collection;
		}

		$declared = $collection['appointments'];
		unset($collection['appointments']);
		if (is_array($declared) === false || (new TimelineProviderMethod())->accepts(name: ($declared['provider'] ?? null)) === false) {
			return $collection;
		}

		$label = ($declared['label'] ?? '');
		if (is_string($label) === false) {
			$label = '';
		}

		$collection['appointments'] = ['label' => $label, 'provider' => $declared['provider']];

		return $collection;
	}//end normalise()

	/**
	 * The appointments a provider answered, held to `{title, location, start, end}`.
	 *
	 * A row without a title or a start is dropped: an appointment is a moment
	 * with a name. At most 10 come through, the longest list a side column card
	 * draws.
	 *
	 * @param array<int, mixed> $entries What the provider answered.
	 *
	 * @return array<int, array{title: string, location: string, start: string, end: string}>
	 *
	 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-one-records-appointments-are-served-to-the-person-it-is-about
	 */
	public function appointments(array $entries): array {
		$out = [];
		foreach ($entries as $entry) {
			$one = $this->appointmentOf(entry: $entry);
			if ($one !== null) {
				$out[] = $one;
			}
		}

		return array_slice($out, 0, 10);
	}//end appointments()

	/**
	 * One entry as an appointment, or null.
	 *
	 * @param mixed $entry The entry.
	 *
	 * @return array{title: string, location: string, start: string, end: string}|null
	 */
	private function appointmentOf(mixed $entry): ?array {
		if (is_array($entry) === false) {
			return null;
		}

		$title = $this->line(value: ($entry['title'] ?? null), length: 120);
		$start = $this->line(value: ($entry['start'] ?? null), length: 40);
		if ($title === '' || $start === '') {
			return null;
		}

		return [
			'title'    => $title,
			'location' => $this->line(value: ($entry['location'] ?? null), length: 160),
			'start'    => $start,
			'end'      => $this->line(value: ($entry['end'] ?? null), length: 40),
		];
	}//end appointmentOf()

	/**
	 * A trimmed single line of at most $length characters, or ''.
	 *
	 * @param mixed $value  The value.
	 * @param int   $length The longest line kept.
	 *
	 * @return string
	 */
	private function line(mixed $value, int $length): string {
		if (is_string($value) === false) {
			return '';
		}

		return mb_substr(trim(preg_replace('/\s+/u', ' ', $value) ?? ''), 0, $length);
	}//end line()
}//end class
