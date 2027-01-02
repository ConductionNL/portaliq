<?php

/**
 * Portaliq Collection Detail Notes Key
 *
 * A collection MAY close one record's card with notes: each a heading and a
 * sentence with `{field}` or `{field:render}` places the record fills, shown
 * only when its `where` holds ("Liever zelf overmaken? Maak € 185,00 over naar
 * NL12 BANK 0123 4567 89 ...", board zuidwaard/PtInvoices). Presentation
 * only, and fail-closed: anything malformed is dropped.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-a-records-card-with-notes
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a collection's well-formed `detailNotes`, or nothing.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-a-records-card-with-notes
 */
class CollectionDetailNotesKey {
	/**
	 * The manifest key on a collection.
	 */
	public const KEY = 'detailNotes';

	/**
	 * The most notes, and the most values in one `where`, kept.
	 */
	private const MAX_NOTES = 4;

	private const MAX_VALUES = 20;

	/**
	 * The longest heading and the longest text kept.
	 */
	private const MAX_LABEL_LENGTH = 200;

	private const MAX_TEXT_LENGTH = 1000;

	/**
	 * A place in a note's text: `{field}` or `{field:render}`.
	 */
	private const PLACE = '/\{([^{}:]*)(?::([^{}]*))?\}/';

	/**
	 * The ways a place may be written.
	 */
	private const RENDERS = ['text', 'currency', 'date', 'iban'];

	/**
	 * Keep the well-formed notes: a text of at most 1000 characters whose
	 * places name fields the collection projects (any field, when it projects
	 * none) in a known render, an optional heading and an optional `where`
	 * with such a field and a list of string values. The key goes when none
	 * is left.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-a-records-card-with-notes
	 */
	public function normalise(array $collection): array {
		if (array_key_exists(self::KEY, $collection) === false) {
			return $collection;
		}

		$declared = $collection[self::KEY];
		unset($collection[self::KEY]);
		if (is_array($declared) === false || array_is_list($declared) === false) {
			return $collection;
		}

		$projected = ($collection['fields'] ?? null);
		$notes     = [];
		foreach (array_slice($declared, 0, self::MAX_NOTES) as $note) {
			$entry = $this->note(note: $note, projected: $projected);
			if ($entry !== []) {
				$notes[] = $entry;
			}
		}

		if ($notes !== []) {
			$collection[self::KEY] = $notes;
		}

		return $collection;
	}//end normalise()

	/**
	 * One well-formed note, or [].
	 *
	 * @param mixed $note      The declared note.
	 * @param mixed $projected The collection's projected `fields`, or null.
	 *
	 * @return array<string, mixed>
	 */
	private function note(mixed $note, mixed $projected): array {
		if (is_array($note) === false) {
			return [];
		}

		$text  = ($note['textTemplate'] ?? null);
		$label = $this->labelOf(label: ($note['label'] ?? ''));
		if ($this->isText(text: $text, projected: $projected) === false || $label === null) {
			return [];
		}

		$entry = ['textTemplate' => trim($text)];
		if ($label !== '') {
			$entry = ['label' => $label] + $entry;
		}

		return $this->withWhere(entry: $entry, note: $note, projected: $projected);
	}//end note()

	/**
	 * A note's label, trimmed, or null when it is not text or is too long.
	 *
	 * @param mixed $label The declared label.
	 *
	 * @return string|null
	 */
	private function labelOf(mixed $label): ?string {
		if (is_string($label) === false || mb_strlen($label) > self::MAX_LABEL_LENGTH) {
			return null;
		}

		return trim($label);
	}//end labelOf()

	/**
	 * The entry with the note's `where` condition, unchanged when the note has
	 * none, or an empty entry when the condition does not hold (it would show
	 * the note on every record).
	 *
	 * @param array<string, mixed> $entry     The entry built so far.
	 * @param array<string, mixed> $note      The declared note.
	 * @param mixed                $projected The collection's projected `fields`, or null.
	 *
	 * @return array<string, mixed>
	 */
	private function withWhere(array $entry, array $note, mixed $projected): array {
		if (array_key_exists('where', $note) === false) {
			return $entry;
		}

		$where = $this->where(where: $note['where'], projected: $projected);
		if ($where === []) {
			return [];
		}

		return $entry + ['where' => $where];
	}//end withWhere()

	/**
	 * Whether a value is a note's text: a string of at most 1000 characters,
	 * not blank, whose places hold.
	 *
	 * @param mixed $text      The declared text.
	 * @param mixed $projected The collection's projected `fields`, or null.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence
	 */
	public function isText(mixed $text, mixed $projected): bool {
		return is_string($text) === true && trim($text) !== '' && mb_strlen($text) <= self::MAX_TEXT_LENGTH
			&& $this->placesHold(text: $text, projected: $projected) === true;
	}//end isText()

	/**
	 * Whether every place in a text names a projected field in a known render.
	 *
	 * @param string $text      The note's text.
	 * @param mixed  $projected The collection's projected `fields`, or null.
	 *
	 * @return bool
	 */
	private function placesHold(string $text, mixed $projected): bool {
		preg_match_all(self::PLACE, $text, $places, PREG_SET_ORDER);
		foreach ($places as $place) {
			$render = ($place[2] ?? '');
			if ($this->isField(field: $place[1], projected: $projected) === false
				|| ($render !== '' && in_array($render, self::RENDERS, true) === false)
			) {
				return false;
			}
		}

		return true;
	}//end placesHold()

	/**
	 * A well-formed `where`: a field and its values, or [].
	 *
	 * @param mixed $where     The declared condition.
	 * @param mixed $projected The collection's projected `fields`, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence
	 */
	public function where(mixed $where, mixed $projected): array {
		if (is_array($where) === false || $this->isField(field: ($where['field'] ?? null), projected: $projected) === false) {
			return [];
		}

		$values = $this->keepValues(values: ($where['values'] ?? []));
		if ($values === []) {
			return [];
		}

		return ['field' => $where['field'], 'values' => $values];
	}//end where()

	/**
	 * The declared values that are non-empty strings of allowed length, at most
	 * the first MAX_VALUES declared.
	 *
	 * @param mixed $values The declared values.
	 *
	 * @return array<int, string>
	 */
	private function keepValues(mixed $values): array {
		$kept = [];
		foreach (array_slice((array)$values, 0, self::MAX_VALUES) as $value) {
			if (is_string($value) === true && $value !== '' && mb_strlen($value) <= self::MAX_LABEL_LENGTH) {
				$kept[] = $value;
			}
		}

		return $kept;
	}//end keepValues()

	/**
	 * Whether a value names a field the collection projects (any field name,
	 * when it projects none).
	 *
	 * @param mixed $field     The value.
	 * @param mixed $projected The collection's projected `fields`, or null.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence
	 */
	public function isField(mixed $field, mixed $projected): bool {
		if (is_string($field) === false || preg_match('/^[A-Za-z0-9_.@-]{1,100}$/', $field) !== 1) {
			return false;
		}

		return is_array($projected) === false || in_array($field, $projected, true) === true;
	}//end isField()
}//end class
