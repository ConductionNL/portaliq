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
	 * A target kind: a name such as `firstResponse`.
	 */
	private const KIND = '/^[A-Za-z][A-Za-z0-9_-]{0,39}$/';

	/**
	 * A month as `YYYY-MM`.
	 */
	private const MONTH = '/^\d{4}-(0[1-9]|1[0-2])$/';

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
		return (new LabelledProviderKey())->normalise(collection: $collection, keys: [self::KEY]);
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
		$rows = array_map(fn (mixed $entry): ?array => $this->rowOf(entry: $entry), array_values($entries));

		return array_slice(array_values(array_filter($rows, static fn (?array $row): bool => $row !== null)), 0, self::MAX_ROWS);
	}//end rows()

	/**
	 * One entry as a service-level row, or null.
	 *
	 * @param mixed $entry The entry.
	 *
	 * @return array{kind: string, label: string, month: string, target: string, average: ?string, measured: int, margin: ?string}|null
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-row-is-dropped
	 */
	private function rowOf(mixed $entry): ?array {
		if (is_array($entry) === false || $this->identified(entry: $entry) === false) {
			return null;
		}

		$target = $this->duration(value: ($entry['target'] ?? null), signed: false);
		if ($target === null) {
			return null;
		}

		return $this->row(entry: $entry, target: $target);
	}//end rowOf()

	/**
	 * A sound entry held to the row's keys.
	 *
	 * @param array<string, mixed> $entry  The entry, with a kind and a month.
	 * @param string               $target Its target, already checked.
	 *
	 * @return array{kind: string, label: string, month: string, target: string, average: ?string, measured: int, margin: ?string}
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-the-month-against-the-targets-is-served
	 */
	private function row(array $entry, string $target): array {
		return [
			'kind'     => (string)$entry['kind'],
			'label'    => $this->line(value: ($entry['label'] ?? '')),
			'month'    => (string)$entry['month'],
			'target'   => $target,
			'average'  => $this->duration(value: ($entry['average'] ?? null), signed: false),
			'measured' => $this->count(value: ($entry['measured'] ?? null)),
			'margin'   => $this->duration(value: ($entry['margin'] ?? null), signed: true),
		];
	}//end row()

	/**
	 * Whether the entry names a target kind and a month.
	 *
	 * @param array<string, mixed> $entry The entry.
	 *
	 * @return boolean
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-row-is-dropped
	 */
	private function identified(array $entry): bool {
		return $this->matches(value: ($entry['kind'] ?? null), pattern: self::KIND) === true
			&& $this->matches(value: ($entry['month'] ?? null), pattern: self::MONTH) === true;
	}//end identified()

	/**
	 * The number of tickets measured: a whole number, never below zero.
	 *
	 * @param mixed $value The value.
	 *
	 * @return integer
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-row-is-dropped
	 */
	private function count(mixed $value): int {
		if (is_int($value) === false) {
			return 0;
		}

		return max(0, $value);
	}//end count()

	/**
	 * Whether the value is text that matches the pattern.
	 *
	 * @param mixed  $value   The value.
	 * @param string $pattern The pattern.
	 *
	 * @return boolean
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-row-is-dropped
	 */
	private function matches(mixed $value, string $pattern): bool {
		return is_string($value) === true && preg_match($pattern, $value) === 1;
	}//end matches()

	/**
	 * A trimmed single line of at most 120 characters, or ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-the-month-against-the-targets-is-served
	 */
	private function line(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return mb_substr(trim(preg_replace('/\s+/u', ' ', $value) ?? ''), 0, 120);
	}//end line()

	/**
	 * The value as an ISO 8601 duration, or null. Only a margin may carry a
	 * leading minus: a margin over the target is negative.
	 *
	 * @param mixed $value  The value.
	 * @param bool  $signed Whether a leading minus is allowed.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-row-is-dropped
	 */
	private function duration(mixed $value, bool $signed): ?string {
		$bare = $value;
		if ($signed === true && is_string($value) === true && str_starts_with($value, '-') === true) {
			$bare = substr($value, 1);
		}

		if ($this->matches(value: $bare, pattern: self::DURATION) === false) {
			return null;
		}

		return (string)$value;
	}//end duration()
}//end class
