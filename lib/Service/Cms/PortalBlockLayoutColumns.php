<?php

/**
 * Portaliq Portal Block Layout Columns
 *
 * The columns a portal's `collection` table draws, in its order: a field
 * name picks the collection's column (board conduction/PtTickets), and an
 * object `{field, label, labels?, render?, itemField?}` draws a column of the
 * block's own for a field the rows carry (board commonground/PtInvoices:
 * Periode from the invoice date as a month, Omschrijving from the names of
 * the invoice lines, Bedrag zonder btw). Each field once, at most twenty;
 * anything else is left out, never guessed.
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
 * @spec openspec/changes/table-block-own-columns/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a collection table's columns to a fixed shape.
 *
 * @spec openspec/changes/table-block-own-columns/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
 */
class PortalBlockLayoutColumns {

	/**
	 * A field name of the rows, or a moment of the record's envelope.
	 */
	private const FIELD_NAME = '/^(?:[A-Za-z_][A-Za-z0-9_]{0,79}|@self\.(?:updated|created))$/';

	/**
	 * A field name of a list item.
	 */
	private const ITEM_FIELD = '/^[A-Za-z_][A-Za-z0-9_]{0,79}$/';

	/**
	 * The renders a block's own column may ask for.
	 */
	private const RENDERS = ['text', 'date', 'month', 'currency', 'badge', 'number', 'open'];

	/**
	 * How a block's own column may stand out from the others (board
	 * commonground/PtInvoices: Periode and Bedrag in bold).
	 */
	private const EMPHASES = ['strong'];

	/**
	 * The entry's `columns`: names and own columns, each field once, at most twenty.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<int, string|array<string, mixed>>> `['columns' => ...]`, or empty.
	 *
	 * @spec openspec/changes/table-block-own-columns/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
	 */
	public function forEntry(array $entry): array {
		$stored = ($entry['columns'] ?? null);
		if (is_array($stored) === false) {
			return [];
		}

		$out    = [];
		$fields = [];
		foreach ($stored as $item) {
			$column = $this->column(item: $item);
			$field  = $this->fieldOf(column: $column);
			if ($field === null || in_array($field, $fields, true) === true) {
				continue;
			}

			$fields[] = $field;
			$out[]    = $column;
		}

		if ($out === []) {
			return [];
		}

		return ['columns' => array_slice($out, 0, 20)];
	}//end forEntry()

	/**
	 * One stored column: a name as it is, an object as its kept parts.
	 *
	 * @param mixed $item The stored column.
	 *
	 * @return string|array<string, mixed>|null The column, or null.
	 */
	private function column(mixed $item): string|array|null {
		if (is_string($item) === true) {
			return $item;
		}

		if (is_array($item) === false || is_string($item['field'] ?? null) === false) {
			return null;
		}

		$column = array_merge(
			['field' => $item['field']],
			$this->words(item: $item),
			$this->picked(value: ($item['render'] ?? null), allowed: self::RENDERS, key: 'render'),
			$this->picked(value: ($item['emphasis'] ?? null), allowed: self::EMPHASES, key: 'emphasis'),
			$this->itemField(item: $item)
		);

		return $this->openWord(column: $column, item: $item);
	}//end column()

	/**
	 * The column, and for an `open` column the one word it draws in every row
	 * (board commonground/PtInvoices "pdf · UBL"); without a word it reads as text.
	 *
	 * @param array<string, mixed> $column The column kept so far.
	 * @param array<string, mixed> $item   The stored column.
	 *
	 * @return array<string, mixed> The column.
	 *
	 * @spec openspec/changes/table-open-column/specs/portal-contribution-contract/spec.md#requirement-a-table-block-column-may-open-its-row-with-one-word
	 */
	private function openWord(array $column, array $item): array {
		if (($column['render'] ?? null) !== 'open') {
			return $column;
		}

		$open = $this->openWords(item: $item);
		if ($open === []) {
			unset($column['render']);
			return $column;
		}

		return array_merge($column, $open);
	}//end openWord()

	/**
	 * An open column's word and its words per language, at most 40 characters each.
	 *
	 * @param array<string, mixed> $item The stored column.
	 *
	 * @return array<string, mixed> `word` and `words`, each only when kept.
	 */
	private function openWords(array $item): array {
		return array_filter(
			[
				'word'  => $this->text(value: ($item['word'] ?? null), max: 40),
				'words' => $this->perLanguage(map: ($item['words'] ?? null), max: 40),
			],
			static fn (mixed $value): bool => $value !== '' && $value !== []
		);
	}//end openWords()

	/**
	 * The column's field when it is a plain field name.
	 *
	 * @param string|array<string, mixed>|null $column The column.
	 *
	 * @return string|null The field, or null.
	 */
	private function fieldOf(string|array|null $column): ?string {
		$field = $column;
		if (is_array($column) === true) {
			$field = $column['field'];
		}

		if (is_string($field) === false || preg_match(self::FIELD_NAME, $field) !== 1) {
			return null;
		}

		return $field;
	}//end fieldOf()

	/**
	 * The heading and the headings per language, non-blank and at most 80 characters.
	 *
	 * @param array<string, mixed> $item The stored column.
	 *
	 * @return array<string, mixed> `label` and `labels`, each only when kept.
	 */
	private function words(array $item): array {
		$out   = [];
		$label = $this->text(value: ($item['label'] ?? null));
		if ($label !== '') {
			$out['label'] = $label;
		}

		$labels = $this->perLanguage(map: ($item['labels'] ?? null), max: 80);
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		return $out;
	}//end words()

	/**
	 * Texts per language code, non-blank and at most `$max` characters.
	 *
	 * @param mixed $map The stored texts by language code.
	 * @param int   $max The longest text kept.
	 *
	 * @return array<string, string> The kept texts.
	 */
	private function perLanguage(mixed $map, int $max): array {
		$out = [];
		foreach ((array) ($map ?? []) as $lang => $word) {
			$text = $this->text(value: $word, max: $max);
			if (is_string($lang) === true && preg_match('/^[a-z]{2}(?:[-_][A-Za-z]{2})?$/', $lang) === 1 && $text !== '') {
				$out[$lang] = $text;
			}
		}

		return $out;
	}//end perLanguage()

	/**
	 * A value when it is one of the allowed words.
	 *
	 * @param mixed              $value   The value as stored.
	 * @param array<int, string> $allowed The allowed words.
	 * @param string             $key     The key to keep it under.
	 *
	 * @return array<string, string> The value under its key, or empty.
	 */
	private function picked(mixed $value, array $allowed, string $key): array {
		if (in_array($value, $allowed, true) === false) {
			return [];
		}

		return [$key => $value];
	}//end picked()

	/**
	 * The field of each list item the cell shows, when it is a plain name.
	 *
	 * @param array<string, mixed> $item The stored column.
	 *
	 * @return array<string, string> `itemField`, or empty.
	 */
	private function itemField(array $item): array {
		$field = ($item['itemField'] ?? null);
		if (is_string($field) === false || preg_match(self::ITEM_FIELD, $field) !== 1) {
			return [];
		}

		return ['itemField' => $field];
	}//end itemField()

	/**
	 * A trimmed string of at most `$max` characters, or ''.
	 *
	 * @param mixed $value The value.
	 * @param int   $max   The longest text kept.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value, int $max=80): string {
		if (is_string($value) === false) {
			return '';
		}

		return mb_substr(trim($value), 0, $max);
	}//end text()
}//end class
