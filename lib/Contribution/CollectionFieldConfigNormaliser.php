<?php

/**
 * Portaliq Collection Field Config Normaliser
 *
 * A collection may say how the values of any of its fields read, through
 * `fieldConfigs.<field>.valueLabels` (the same map a column carries) and
 * `fieldConfigs.<field>.label`. It is how a detail field that is no column
 * reads in words: "service" as "Dienstverlening". Presentation only, and
 * fail-closed: anything malformed is dropped, never thrown.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-say-how-the-values-of-any-of-its-fields-read
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a collection's well-formed `fieldConfigs`, or nothing.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-say-how-the-values-of-any-of-its-fields-read
 */
class CollectionFieldConfigNormaliser {
	/**
	 * The manifest key on a collection.
	 */
	public const KEY = 'fieldConfigs';

	/**
	 * The longest field label kept.
	 */
	private const MAX_LABEL_LENGTH = 200;

	/**
	 * The display formats a field may ask for; `iban` writes an account
	 * number in groups of four (board zuidwaard/PtAccount); `facts` reads a
	 * list of `{label, labels?, value, render?}` as one fact each (board
	 * rijkshuisstijl/PtCase 'Uw verzoek'); `date` reads a moment as a date on a
	 * card that has no column for the field (board conduction/PtTicket); `links` reads a list of
	 * `{kind, title, detail?}` as link rows (board conduction/PtTicket 'Hoort bij').
	 *
	 * @spec openspec/changes/archive/2026-12-05-a-detail-field-names-an-account-and-its-holder/tasks.md#task-1
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-hold-a-list-of-facts-each-read-as-a-fact-of-its-own
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
	 */
	private const FORMATS = ['nl-licence-plate', 'eur', 'lines', 'address', 'iban', 'facts', 'date', 'links'];

	/**
	 * The render kinds a line column or a total may ask for.
	 */
	private const LINE_RENDERS = ['text', 'number', 'currency', 'date', 'chip', 'link'];

	/**
	 * The tones a `chip` column may give a value: the data badge's states.
	 */
	private const CHIP_TONES = ['neutral', 'success', 'warning', 'error', 'info'];

	/**
	 * The most columns, and the most totals, a line field keeps.
	 */
	private const MAX_LINE_ENTRIES = 8;

	/**
	 * Sanitise the collection's `fieldConfigs`: per field, a string `label`
	 * (a blank one kept as '', the field then reads without a label), a
	 * known display `format`, a `template` that holds `{value}`, and a
	 * well-formed `valueLabels`, for a field the collection
	 * projects (or any field, when it projects none). The key goes when
	 * nothing usable is left.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-say-how-the-values-of-any-of-its-fields-read
	 */
	public function normalise(array $collection): array {
		if (array_key_exists(self::KEY, $collection) === false) {
			return $collection;
		}

		$declared = $collection[self::KEY];
		unset($collection[self::KEY]);
		if (is_array($declared) === false) {
			return $collection;
		}

		$configs = $this->configsOf(declared: $declared, projected: ($collection['fields'] ?? null));
		if ($configs !== []) {
			$collection[self::KEY] = $configs;
		}

		return $collection;
	}//end normalise()

	/**
	 * The declared field configs that hold, by field.
	 *
	 * @param array<mixed, mixed> $declared  The declared configs.
	 * @param mixed               $projected The collection's projected `fields`, or null.
	 *
	 * @return array<mixed, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-say-how-the-values-of-any-of-its-fields-read
	 */
	private function configsOf(array $declared, mixed $projected): array {
		$configs = [];
		foreach ($declared as $field => $config) {
			$entry = $this->fieldEntry(field: $field, config: $config, projected: $projected);
			if ($entry !== []) {
				$configs[$field] = $entry;
			}
		}

		return $configs;
	}//end configsOf()

	/**
	 * The usable config of one declared field, or [] when the field is no
	 * name, its config no map, or it is a field the collection does not
	 * project.
	 *
	 * @param mixed $field     The declared field name.
	 * @param mixed $config    The declared config.
	 * @param mixed $projected The collection's projected `fields`, or null.
	 *
	 * @return array<string, mixed>
	 */
	private function fieldEntry(mixed $field, mixed $config, mixed $projected): array {
		if (is_string($field) === false || $field === '' || is_array($config) === false) {
			return [];
		}

		if (is_array($projected) === true && in_array($field, $projected, true) === false) {
			return [];
		}

		return $this->entry(config: $config);
	}//end fieldEntry()

	/**
	 * The usable part of one field's config.
	 *
	 * @param array<mixed> $config The declared config.
	 *
	 * @return array<string, mixed>
	 */
	private function entry(array $config): array {
		$entry  = $this->labelOf(label: ($config['label'] ?? null));
		$format = ($config['format'] ?? null);
		if (in_array($format, self::FORMATS, true) === true) {
			$entry['format'] = $format;
		}

		$entry += $this->templateOf(template: ($config['template'] ?? null));
		if (($entry['format'] ?? null) === 'lines') {
			$entry = $this->withLines(entry: $entry, config: $config);
		}

		return (new ValueLabelsNormaliser())->apply(entry: $entry, source: $config);
	}//end entry()

	/**
	 * The label a field config keeps: its text, or an empty one when it is blank.
	 *
	 * An empty label is a choice: the field reads without one (the address in a
	 * product's meta line, board ThemeOverview), and the schema's title is not
	 * filled in for it.
	 *
	 * @param mixed $label The declared label.
	 *
	 * @return array{label?: string}
	 */
	private function labelOf(mixed $label): array {
		if (is_string($label) === true && trim($label) === '') {
			return ['label' => ''];
		}

		if (is_string($label) === true && mb_strlen($label) <= self::MAX_LABEL_LENGTH) {
			return ['label' => $label];
		}

		return [];
	}//end labelOf()

	/**
	 * The template a field config keeps: a text holding `{value}`, which writes
	 * the value inside its own words in a product's meta line ("Nog {value}
	 * bezoekersuren over", board ThemeOverview).
	 *
	 * @param mixed $template The declared template.
	 *
	 * @return array{template?: string}
	 */
	private function templateOf(mixed $template): array {
		if (is_string($template) === true
			&& str_contains($template, '{value}') === true
			&& mb_strlen($template) <= self::MAX_LABEL_LENGTH
		) {
			return ['template' => $template];
		}

		return [];
	}//end templateOf()

	/**
	 * A line field's `columns` and `totals`: each a field name with a label
	 * and a known render kind (a total may be `emphasis`). Without a column
	 * the field is no table, so its `lines` format goes.
	 *
	 * @param array<string, mixed> $entry  The entry so far.
	 * @param array<mixed>         $config The declared config.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals
	 */
	private function withLines(array $entry, array $config): array {
		$columns = $this->lineEntries(declared: ($config['columns'] ?? null), withEmphasis: false);
		if ($columns === []) {
			unset($entry['format']);
			return $entry;
		}

		$entry['columns'] = $columns;
		$totals = $this->lineEntries(declared: ($config['totals'] ?? null), withEmphasis: true);
		if ($totals !== []) {
			$entry['totals'] = $totals;
		}

		return $entry;
	}//end withLines()

	/**
	 * The well-formed entries of a line field's `columns` or `totals`.
	 *
	 * @param mixed $declared     The declared list.
	 * @param bool  $withEmphasis Whether an entry may carry `emphasis`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function lineEntries(mixed $declared, bool $withEmphasis): array {
		if (is_array($declared) === false || array_is_list($declared) === false) {
			return [];
		}

		$entries = [];
		foreach (array_slice($declared, 0, self::MAX_LINE_ENTRIES) as $item) {
			if (is_array($item) === false) {
				continue;
			}

			$line = $this->decoratedEntry(item: $item, withEmphasis: $withEmphasis);
			if ($line !== null) {
				$entries[] = $line;
			}
		}

		return $entries;
	}//end lineEntries()

	/**
	 * One entry of a line field's `columns` or `totals`, or null when its
	 * field is not a plain name.
	 *
	 * @param array<mixed> $item         The declared entry.
	 * @param bool         $withEmphasis Whether the entry may carry `emphasis`.
	 *
	 * @return array<string, mixed>|null
	 */
	private function lineEntry(array $item, bool $withEmphasis): ?array {
		$field = ($item['field'] ?? null);
		if ($this->isPlainFieldName(field: $field) === false) {
			return null;
		}

		$line = (['field' => $field] + $this->labelEntry(item: $item));

		if (in_array(($item['render'] ?? null), self::LINE_RENDERS, true) === true) {
			$line = $this->withRender(line: $line, item: $item);
		}

		if ($withEmphasis === true && ($item['emphasis'] ?? null) === true) {
			$line['emphasis'] = true;
		}

		return $line;
	}//end lineEntry()

	/**
	 * Whether a declared field is a plain name (letters, digits and `_.@-`, at most 100 characters).
	 *
	 * @param mixed $field The declared field.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true string $field
	 */
	private function isPlainFieldName(mixed $field): bool {
		return is_string($field) === true && preg_match('/^[A-Za-z0-9_.@-]{1,100}$/', $field) === 1;
	}//end isPlainFieldName()

	/**
	 * The `label` of a declared entry as a one-key array, or [] when it is not a short string.
	 *
	 * @param array<mixed> $item The declared entry.
	 *
	 * @return array<string, string>
	 */
	private function labelEntry(array $item): array {
		$label = ($item['label'] ?? null);
		if (is_string($label) === true && mb_strlen($label) <= self::MAX_LABEL_LENGTH) {
			return ['label' => $label];
		}

		return [];
	}//end labelEntry()

	/**
	 * One entry of a line field's `columns` or `totals`, a column with its
	 * empty word and, for a link column, its address and word.
	 *
	 * @param array<mixed> $item         The declared entry.
	 * @param bool         $withEmphasis Whether the entry may carry `emphasis` (a total, not a column).
	 *
	 * @return array<string, mixed>|null
	 */
	private function decoratedEntry(array $item, bool $withEmphasis): ?array {
		$line = $this->lineEntry(item: $item, withEmphasis: $withEmphasis);
		if ($line === null || $withEmphasis === true) {
			return (new ColumnLinkNormaliser())->forTotal(entry: $line);
		}

		$line = (new ColumnEmptyTextNormaliser())->apply(entry: $line, source: $item);
		return (new ColumnLinkNormaliser())->apply(entry: $line, source: $item);
	}//end decoratedEntry()

	/**
	 * A line entry with its known render; a `chip` column also keeps its
	 * words per value (`valueLabels`) and its tone per value (`tones`, a known
	 * tone per value key, at most one hundred).
	 *
	 * @param array<string, mixed> $line The entry so far.
	 * @param array<mixed>         $item The declared entry.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals
	 */
	private function withRender(array $line, array $item): array {
		$line['render'] = $item['render'];
		if ($item['render'] !== 'chip') {
			return $line;
		}

		$line  = (new ValueLabelsNormaliser())->apply(entry: $line, source: $item);
		$tones = array_filter(
			array_slice((array) ($item['tones'] ?? []), 0, 100, true),
			fn (mixed $tone): bool => in_array($tone, self::CHIP_TONES, true)
		);
		if ($tones !== []) {
			$line['tones'] = array_combine(array_map('strval', array_keys($tones)), $tones);
		}

		return $line;
	}//end withRender()
}//end class
