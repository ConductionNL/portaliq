<?php

/**
 * Portaliq Collection List Keys (site-mijn-omgeving-components)
 *
 * A `collection` block may show only its first rows (`limit`, 1 to 50) in a
 * declared order (`sort: {field, direction}` on a projected field), and as
 * cards naming each row (`display: cards`, `titleFields`, `progress`); a
 * `calendar` block may show only today, this week or this month (`range`).
 * A value that does not fit is dropped and the block stays as it was.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Normalises `limit` and `sort` on a collection block and `range` on a calendar block.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
 */
class CollectionListKeys {
	/**
	 * The most rows a collection block may show.
	 */
	private const MAX_LIMIT = 50;

	/**
	 * The ranges a calendar block may show.
	 */
	private const RANGES = ['day', 'week', 'month'];

	/**
	 * The longest block heading kept (collection-block-label).
	 */
	private const MAX_LABEL = 120;

	/**
	 * The most values a `rowsWhen` condition may list.
	 */
	private const MAX_WHEN_VALUES = 20;

	/**
	 * The `limit`, `sort`, `label` and `skip` a collection block keeps.
	 *
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection it reads, or null when unknown.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-keeps-its-own-heading
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-leave-the-page-while-it-is-empty
	 */
	public function collectionKeys(array $block, ?array $collection): array {
		$out = $this->limit(block: $block);

		// The block's own heading ("Latest grades"), which wins over the
		// collection's label (collection-block-label).
		$out += $this->label(block: $block);
		// Rows to leave out at the start (collection-skip).
		$out += $this->skip(block: $block);
		// Only the rows whose field holds one of these values.
		$out += $this->rowsWhen(block: $block, collection: $collection);
		// The block leaves the page while its collection is empty (site-school-blocks T12).
		if (($block['hideWhenEmpty'] ?? null) === true) {
			$out['hideWhenEmpty'] = true;
		}

		$out += $this->sort(block: $block, collection: $collection);

		// The school displays (rows, bars, chips, richer cards), site-school-blocks.
		return $out + $this->cards(block: $block, collection: $collection) + (new DisplayKeys())->keys(block: $block, collection: $collection);
	}//end collectionKeys()

	/**
	 * The block's row limit: a whole number from 1 to the largest limit, else nothing.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, int> `['limit' => n]` or [].
	 */
	private function limit(array $block): array {
		$limit = ($block['limit'] ?? null);
		if (is_int($limit) === false || $limit < 1 || $limit > self::MAX_LIMIT) {
			return [];
		}

		return ['limit' => $limit];
	}//end limit()

	/**
	 * The block's sort: kept when its field is projected and its direction is asc or desc.
	 *
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection it reads, or null when unknown.
	 *
	 * @return array<string, array<string, mixed>> `['sort' => {field, direction}]` or [].
	 */
	private function sort(array $block, ?array $collection): array {
		$sort = ($block['sort'] ?? null);
		if (is_array($sort) === false
			|| $this->projects(collection: $collection, field: ($sort['field'] ?? null)) === false
			|| in_array(($sort['direction'] ?? null), ['asc', 'desc'], true) === false
		) {
			return [];
		}

		return ['sort' => ['field' => $sort['field'], 'direction' => $sort['direction']]];
	}//end sort()

	/**
	 * How many rows to leave out at the start, after the order and before
	 * the limit: a whole number from 1 to the largest limit, else nothing.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, int> `['skip' => n]` or [].
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-leave-out-its-first-rows
	 */
	private function skip(array $block): array {
		$skip = ($block['skip'] ?? null);
		if (is_int($skip) === false || $skip < 1 || $skip > self::MAX_LIMIT) {
			return [];
		}

		return ['skip' => $skip];
	}//end skip()

	/**
	 * The block's `rowsWhen: {field, in}`: it shows only the rows whose field
	 * holds one of the values (the visits still to come, not the ones done).
	 * Kept when the field is projected and `in` lists 1 to MAX_WHEN_VALUES
	 * strings or numbers; dropped whole otherwise, so the block shows every
	 * row as it did without one. Presentation only: it narrows what the block
	 * draws, never what the subject may read.
	 *
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection it reads, or null when unknown.
	 *
	 * @return array<string, array{field: string, in: array<int, string|int|float>}>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-show-only-the-rows-whose-field-holds-one-of-its-values
	 */
	private function rowsWhen(array $block, ?array $collection): array {
		$when = ($block['rowsWhen'] ?? null);
		if (is_array($when) === false || $this->projects(collection: $collection, field: ($when['field'] ?? null)) === false) {
			return [];
		}

		$values = ($when['in'] ?? null);
		if ($this->isValueList(values: $values) === false) {
			return [];
		}

		return ['rowsWhen' => ['field' => $when['field'], 'in' => array_values($values)]];
	}//end rowsWhen()

	/**
	 * Whether a `rowsWhen.in` is a list of 1 to MAX_WHEN_VALUES strings or numbers.
	 *
	 * @param mixed $values The declared values.
	 *
	 * @return bool
	 */
	private function isValueList(mixed $values): bool {
		if ($this->isBoundedList(values: $values) === false) {
			return false;
		}

		foreach ($values as $value) {
			if ($this->isWhenValue(value: $value) === false) {
				return false;
			}
		}

		return true;
	}//end isValueList()

	/**
	 * Whether `rowsWhen.in` is a list of 1 to MAX_WHEN_VALUES entries.
	 *
	 * @param mixed $values The declared values.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true array $values
	 */
	private function isBoundedList(mixed $values): bool {
		return is_array($values) === true && $values !== [] && count($values) <= self::MAX_WHEN_VALUES;
	}//end isBoundedList()

	/**
	 * Whether one `rowsWhen.in` value is a string or a number.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return bool
	 */
	private function isWhenValue(mixed $value): bool {
		return is_scalar($value) === true && is_bool($value) === false;
	}//end isWhenValue()

	/**
	 * The block's own heading, trimmed, when it is a short non-blank string.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string> `['label' => ...]` or [].
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-keeps-its-own-heading
	 */
	private function label(array $block): array {
		$label = ($block['label'] ?? null);
		if (is_string($label) === false || trim($label) === '' || mb_strlen(trim($label)) > self::MAX_LABEL) {
			return [];
		}

		return ['label' => trim($label)];
	}//end label()

	/**
	 * `display: cards`, the `titleFields` that name each card, and its
	 * `progress: {valueField, totalField, label}`, every named field projected
	 * (REQ-SMO-028). A progress that does not fit is dropped and the cards
	 * stay.
	 *
	 * WHY `titleFields` IS KEPT HERE. REQ-SMO-028 says each card MUST show the
	 * row's title, and ProgressCards.vue falls back to `name`, `title` and
	 * `givenName` when nothing names the row. A schema with none of those three
	 * drew a bar and a number and nothing identifying, which is merely
	 * unhelpful with one row and unusable with several: the reader cannot tell
	 * which row a bar belongs to. Measured on learniq's workplace-trainer
	 * overview over `bpv-placement`, 4 October 2026. The key is the same
	 * `titleFields` a `tasks` or `inbox` block already takes, so an app that
	 * can name a task row can name a card with what it already knows.
	 *
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-show-its-rows-as-cards-with-a-progress-figure-req-smo-028
	 */
	private function cards(array $block, ?array $collection): array {
		if (($block['display'] ?? null) !== 'cards') {
			return [];
		}

		$out = ['display' => 'cards'];
		$titles = $this->titleFields(block: $block, collection: $collection);
		if ($titles !== []) {
			$out['titleFields'] = $titles;
		}

		return $out + $this->progress(declared: ($block['progress'] ?? null), collection: $collection);
	}//end cards()

	/**
	 * The cards' progress figure as `['progress' => …]`: a value and a total
	 * field the collection both projects, and a label when it says
	 * something; nothing otherwise.
	 *
	 * @param mixed                     $declared   The declared progress.
	 * @param array<string, mixed>|null $collection The collection.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function progress(mixed $declared, ?array $collection): array {
		if (is_array($declared) === false
			|| $this->projects(collection: $collection, field: ($declared['valueField'] ?? null)) === false
			|| $this->projects(collection: $collection, field: ($declared['totalField'] ?? null)) === false
		) {
			return [];
		}

		$fields = ['valueField' => $declared['valueField'], 'totalField' => $declared['totalField']];
		return ['progress' => $fields + $this->progressLabel(declared: $declared)];
	}//end progress()

	/**
	 * A progress figure's label as `['label' => …]`, trimmed, when it says
	 * something.
	 *
	 * @param array<string, mixed> $declared The declared progress.
	 *
	 * @return array<string, string>
	 */
	private function progressLabel(array $declared): array {
		if (is_string($declared['label'] ?? null) === true && trim($declared['label']) !== '') {
			return ['label' => trim($declared['label'])];
		}

		return [];
	}//end progressLabel()

	/**
	 * The projected fields that name each card, in the order declared.
	 *
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-show-its-rows-as-cards-with-a-progress-figure-req-smo-028
	 */
	private function titleFields(array $block, ?array $collection): array {
		$titles = [];
		foreach ((array)($block['titleFields'] ?? []) as $field) {
			if ($this->projects(collection: $collection, field: $field) === true) {
				$titles[] = $field;
			}
		}

		return $titles;
	}//end titleFields()

	/**
	 * The `range` a calendar block keeps: `day`, `week` or `month`.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
	 */
	public function calendarKeys(array $block): array {
		$range = ($block['range'] ?? null);
		if (in_array($range, self::RANGES, true) === true) {
			return ['range' => $range];
		}

		return [];
	}//end calendarKeys()

	/**
	 * Whether the collection projects this field (any field, when it projects none).
	 *
	 * @param array<string, mixed>|null $collection The collection.
	 * @param mixed                     $field      The declared field.
	 *
	 * @return bool
	 */
	private function projects(?array $collection, mixed $field): bool {
		if (is_string($field) === false || $field === '' || $collection === null) {
			return false;
		}

		$fields = ($collection['fields'] ?? null);
		return is_array($fields) === false || in_array($field, $fields, true) === true;
	}//end projects()
}//end class
