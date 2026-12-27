<?php

/**
 * ServiceLevelsProviderMethod
 *
 * Keeps a collection's `serviceLevels: {label, provider}`: how the operator
 * did this month against the service levels of the client's agreement
 * (pipelinq's `clientServiceLevels`, board conduction/PtTickets "De maand
 * tegen de afspraken"). Shaped like `appointments` and `timeline`, so a
 * malformed declaration is dropped and no provider is ever called by a name
 * the contribution did not state (client-support-contract REQ-CSP-004).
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
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Normalises a collection's service-levels declaration and the rows its provider answers.
 *
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-service-levels-of-one-record
 */
class ServiceLevelsProviderMethod {

	/**
	 * The declaration key.
	 */
	public const KEY = 'serviceLevels';

	/**
	 * The most rows that come through: one per target kind of an agreement.
	 */
	private const MAX_ROWS = 10;

	/**
	 * An ISO 8601 duration of days, hours, minutes and seconds (`PT4H`, `PT1H40M`, `P2D`).
	 */
	private const DURATION = '/^P(?=\d|T\d)(\d+D)?(T(?=\d)(\d+H)?(\d+M)?(\d+S)?)?$/';

	/**
	 * The collection with a sound `serviceLevels` key, or without the key.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-service-levels-of-one-record
	 */
	public function normalise(array $collection): array {
		if (array_key_exists(self::KEY, $collection) === false) {
			return $collection;
		}

		$declared = $collection[self::KEY];
		unset($collection[self::KEY]);
		if (is_array($declared) === false || (new TimelineProviderMethod())->accepts(name: ($declared['provider'] ?? null)) === false) {
			return $collection;
		}

		$label = ($declared['label'] ?? '');
		if (is_string($label) === false) {
			$label = '';
		}

		$collection[self::KEY] = ['label' => $label, 'provider' => $declared['provider']];

		return $collection;
	}//end normalise()

	/**
	 * The rows a provider answered, held to
	 * `{kind, label, month, target, average, measured, margin}`. A row without
	 * a kind, a month or a sound target is dropped: a service level is a
	 * promise for a month. An average or margin that is not a duration is
	 * null, as when nothing was measured. At most 10 rows come through.
	 *
	 * @param array<int, mixed> $entries What the provider answered.
	 *
	 * @return array<int, array{kind: string, label: string, month: string, target: string, average: ?string, measured: int, margin: ?string}>
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-one-records-service-levels-are-served-to-its-organisation
	 */
	public function rows(array $entries): array {
		$out = [];
		foreach ($entries as $entry) {
			$one = $this->rowOf(entry: $entry);
			if ($one !== null) {
				$out[] = $one;
			}
		}

		return array_slice($out, 0, self::MAX_ROWS);
	}//end rows()

	/**
	 * One entry as a service-level row, or null.
	 *
	 * @param mixed $entry The entry.
	 *
	 * @return array{kind: string, label: string, month: string, target: string, average: ?string, measured: int, margin: ?string}|null
	 */
	private function rowOf(mixed $entry): ?array {
		if (is_array($entry) === false) {
			return null;
		}

		$kind   = $entry['kind'] ?? null;
		$month  = $entry['month'] ?? null;
		$target = $this->duration(value: ($entry['target'] ?? null), signed: false);
		if (is_string($kind) === false || preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,39}$/', $kind) !== 1
			|| is_string($month) === false || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1
			|| $target === null
		) {
			return null;
		}

		$label = $entry['label'] ?? '';
		if (is_string($label) === false) {
			$label = '';
		}

		$measured = $entry['measured'] ?? 0;
		if (is_int($measured) === false || $measured < 0) {
			$measured = 0;
		}

		return [
			'kind'     => $kind,
			'label'    => mb_substr(trim(preg_replace('/\s+/u', ' ', $label) ?? ''), 0, 120),
			'month'    => $month,
			'target'   => $target,
			'average'  => $this->duration(value: ($entry['average'] ?? null), signed: false),
			'measured' => $measured,
			'margin'   => $this->duration(value: ($entry['margin'] ?? null), signed: true),
		];
	}//end rowOf()

	/**
	 * The value as an ISO 8601 duration, or null. Only a margin may carry a
	 * leading minus: a margin over the target is negative.
	 *
	 * @param mixed $value  The value.
	 * @param bool  $signed Whether a leading minus is allowed.
	 *
	 * @return string|null
	 */
	private function duration(mixed $value, bool $signed): ?string {
		if (is_string($value) === false) {
			return null;
		}

		$bare = $value;
		if ($signed === true && str_starts_with($value, '-') === true) {
			$bare = substr($value, 1);
		}

		if (preg_match(self::DURATION, $bare) !== 1) {
			return null;
		}

		return $value;
	}//end duration()
}//end class
