<?php

/**
 * Portaliq Block Note Figures
 *
 * The figures of a side-column note: the counts it declares over the rows
 * of its collection (per name a `where` filter, a `since` period, an
 * `average` between two date fields and a `mean` of one field), and how it
 * is filled from the open record (`fromRecord` and its `term`).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/changes/aside-note-counts/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps a note's declared counts and record filling in shape. Built by PortalBlockNotes.
 *
 * @spec openspec/changes/aside-note-counts/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
 */
final class BlockNoteFigures {
	/**
	 * The placeholders the note counts over its collection's rows on the
	 * page, well formed: `counts: {name: {where?: {field, in}, since?:
	 * {field, period: month}, average?: {from, to}, mean?: {field}}}` (board
	 * conduction/PtTickets "Deze maand"; `average` reads the mean time
	 * between two moments of the rows, "Reactietijd"; `mean` the mean of a
	 * number, "Tevredenheid").
	 * A count with a malformed part is left out.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> `['counts' => ...]`, or nothing.
	 *
	 * @spec openspec/changes/aside-note-counts/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
	 */
	public function counting(array $note): array {
		$counts = ($note['counts'] ?? null);
		if (is_array($counts) === false || array_is_list($counts) === true) {
			return [];
		}

		$out = [];
		foreach (array_slice($counts, 0, 8, true) as $name => $count) {
			$one = $this->count(name: $name, count: $count);
			if ($one !== null) {
				$out[$name] = $one;
			}
		}

		if ($out === []) {
			return [];
		}

		return ['counts' => $out];
	}//end counting()

	/**
	 * The reader of each part a count may carry.
	 *
	 * @return array<string, callable(mixed): (array<string, mixed>|null)> The readers by part.
	 */
	private function countReaders(): array {
		return [
			'where'   => $this->countWhere(...),
			'since'   => $this->countSince(...),
			'average' => $this->countAverage(...),
			'mean'    => $this->countMean(...),
			'within'  => $this->countWithin(...),
			'names'   => $this->countMean(...),
		];
	}//end countReaders()

	/**
	 * One count, or null when its name or a part is malformed.
	 *
	 * @param mixed $name  The placeholder name.
	 * @param mixed $count The count as stored.
	 *
	 * @return array<string, mixed>|null The count.
	 */
	private function count(mixed $name, mixed $count): ?array {
		if (is_string($name) === false || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,31}$/', $name) !== 1 || is_array($count) === false) {
			return null;
		}

		$one = [];
		foreach ($this->countReaders() as $part => $reader) {
			if (array_key_exists($part, $count) === false) {
				continue;
			}

			$read = $reader($count[$part]);
			if ($read === null) {
				return null;
			}

			$one[$part] = $read;
		}

		return $one;
	}//end count()

	/**
	 * A count's `where` part: `{field, in}`, or null when malformed.
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 */
	private function countWhere(mixed $part): ?array {
		if (is_array($part) === false
			|| $this->isFieldValue(value: ($part['field'] ?? null)) === false
			|| is_array(($part['in'] ?? null)) === false
			|| $part['in'] === []
		) {
			return null;
		}

		$values = array_map(
			fn (mixed $value): string => match (is_scalar($value)) {
				true => (string) $value,
				false => '',
			},
			array_slice(array_values($part['in']), 0, 12)
		);

		return ['field' => $part['field'], 'in' => $values];
	}//end countWhere()

	/**
	 * A count's `since` part: `{field, period: month}`, or null when malformed.
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 */
	private function countSince(mixed $part): ?array {
		if (is_array($part) === false
			|| $this->isFieldValue(value: ($part['field'] ?? null)) === false
			|| ($part['period'] ?? null) !== 'month'
		) {
			return null;
		}

		return ['field' => $part['field'], 'period' => 'month'];
	}//end countSince()

	/**
	 * A count's `average` part: `{from, to}`, or null when malformed.
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 */
	private function countAverage(mixed $part): ?array {
		if (is_array($part) === false
			|| $this->isFieldValue(value: ($part['from'] ?? null)) === false
			|| $this->isFieldValue(value: ($part['to'] ?? null)) === false
		) {
			return null;
		}

		return ['from' => $part['from'], 'to' => $part['to']];
	}//end countAverage()

	/**
	 * A count's `within` part: `{from, to, minutes}`, or null when malformed
	 * (board conduction/PtTickets "Je afspraken": the share answered in time).
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-share-of-its-rows-done-within-a-time
	 */
	private function countWithin(mixed $part): ?array {
		$moments = $this->countAverage(part: $part);
		$minutes = ($part['minutes'] ?? null);
		if ($moments === null || is_int($minutes) === false || $minutes < 1) {
			return null;
		}

		return [...$moments, 'minutes' => $minutes];
	}//end countWithin()

	/**
	 * A count's `mean` part, and its `names` part (the distinct values of a
	 * field over the rows, as a list of names): `{field}`, or null when
	 * malformed.
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 */
	private function countMean(mixed $part): ?array {
		if (is_array($part) === false || $this->isFieldValue(value: ($part['field'] ?? null)) === false) {
			return null;
		}

		return ['field' => $part['field']];
	}//end countMean()

	/**
	 * Whether a value is a string that is a field name a record may carry.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool True for a field name.
	 */
	private function isFieldValue(mixed $value): bool {
		return is_string($value) === true && $this->isField(name: $value) === true;
	}//end isFieldValue()

	/**
	 * How a side-column note is filled from the open record: `fromRecord`
	 * and the `term` it counts (`from`, one field or a list
	 * tried in order, `until`, and `endedField`, filled once the record has
	 * ended). Each only when well formed, and none
	 * unless the note is filled from the record.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> The settings that are set.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
	 */
	public function filling(array $note): array {
		if (($note['fromRecord'] ?? null) !== true) {
			return [];
		}

		$out = ['fromRecord' => true];

		// The figure as a line with a bar of the term (board kvk/PtStatus Termijn).
		if (($note['figureDisplay'] ?? null) === 'bar') {
			$out['figureDisplay'] = 'bar';
		}

		$term = $this->recordTerm(term: ($note['term'] ?? null));
		if ($term !== null) {
			$out['term'] = $term;
		}

		return $out;
	}//end filling()

	/**
	 * The first row of its block a note filled from the record is filled
	 * from (`fromRow: {field, in}`, board commonground/PtCredentials "Staat
	 * klaar"), only when well formed.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> `['fromRow' => ...]`, or nothing.
	 *
	 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
	 */
	public function rowFilter(array $note): array {
		if (($note['fromRecord'] ?? null) !== true) {
			return [];
		}

		$fromRow = $this->countWhere(part: ($note['fromRow'] ?? null));
		if ($fromRow === null) {
			return [];
		}

		return ['fromRow' => $fromRow];
	}//end rowFilter()

	/**
	 * The term a record-filled note counts: `from` (at most four fields, tried
	 * in order), `until` and, when well formed, `endedField`.
	 *
	 * @param mixed $term The term as stored.
	 *
	 * @return array<string, mixed>|null The term, or null when it is not well formed.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
	 */
	private function recordTerm(mixed $term): ?array {
		if (is_array($term) === false) {
			return null;
		}

		$from  = $this->termFrom(term: $term);
		$until = ($term['until'] ?? null);
		if ($from === [] || $this->isFieldValue(value: $until) === false) {
			return null;
		}

		return ['from' => array_slice($from, 0, 4), 'until' => $until] + $this->endedField(term: $term);
	}//end recordTerm()

	/**
	 * The term's `endedField`, filled once the record has ended, when it is a field name.
	 *
	 * @param array<string, mixed> $term The term as stored.
	 *
	 * @return array<string, string> `['endedField' => name]`, or [] without one.
	 */
	private function endedField(array $term): array {
		$ended = ($term['endedField'] ?? null);

		if ($this->isFieldValue(value: $ended) === false) {
			return [];
		}

		return ['endedField' => $ended];
	}//end endedField()

	/**
	 * The term's `from` fields that are field names, one or a list, in order.
	 *
	 * @param array<string, mixed> $term The term as stored.
	 *
	 * @return array<int, string> The field names.
	 */
	private function termFrom(array $term): array {
		return array_values(
			array_filter(
				(array) ($term['from'] ?? []),
				fn (mixed $field): bool => $this->isFieldValue(value: $field)
			)
		);
	}//end termFrom()

	/**
	 * Whether a name is a field name a record may carry.
	 *
	 * @param string $name The name.
	 *
	 * @return bool True for a field name.
	 */
	private function isField(string $name): bool {
		return preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,79}$/', $name) === 1;
	}//end isField()
}//end class
