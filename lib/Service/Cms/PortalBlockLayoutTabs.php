<?php

/**
 * Portaliq Portal Block Layout Tabs
 *
 * The tabs a portal draws over a `collection` table (board conduction/PtTickets:
 * Open, Wacht op jou, Opgelost, Alles, each with its count): one field of the
 * rows and up to six tabs, each an id, a label (per language under `labels`)
 * and the field values it holds; a tab without values shows every row.
 * Anything else is left out, never guessed.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a collection table's tabs to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutTabs {

	/**
	 * At most this many tabs.
	 */
	public const MAX_TABS = 6;

	/**
	 * At most this many values per tab.
	 */
	private const MAX_VALUES = 20;

	/**
	 * A label or a value is at most this long.
	 */
	private const TEXT_LENGTH = 80;

	/**
	 * A field name or a tab id.
	 */
	private const NAME = '/^[A-Za-z][A-Za-z0-9_-]*$/';

	/**
	 * A language code.
	 */
	private const LOCALE = '/^[a-z]{2}(-[A-Za-z]{2})?$/';

	/**
	 * The entry's `tabs` in a fixed shape, or nothing.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<string, mixed>> `['tabs' => ...]`, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function forEntry(array $entry): array {
		$tabs = ($entry['tabs'] ?? null);
		if (is_array($tabs) === false || is_string($tabs['field'] ?? null) === false) {
			return [];
		}

		if (preg_match(self::NAME, $tabs['field']) !== 1 || is_array($tabs['items'] ?? null) === false) {
			return [];
		}

		$items = [];
		$seen  = [];
		foreach ($tabs['items'] as $item) {
			$one = $this->tab(item: $item);
			if ($one === null || isset($seen[$one['id']]) === true) {
				continue;
			}

			$seen[$one['id']] = true;
			$items[]          = $one;
			if (count($items) === self::MAX_TABS) {
				break;
			}
		}

		if ($items === []) {
			return [];
		}

		return ['tabs' => ['field' => $tabs['field'], 'items' => $items]];
	}//end forEntry()

	/**
	 * One tab: an id and a label, its labels per language and its values; null without an id or a label.
	 *
	 * @param mixed $item The tab as stored.
	 *
	 * @return array<string, mixed>|null The tab.
	 */
	private function tab(mixed $item): ?array {
		$out = $this->named(item: $item);
		if ($out === null) {
			return null;
		}

		$labels = $this->labels(labels: ($item['labels'] ?? null));
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		$values = $this->values(values: ($item['in'] ?? null));
		if ($values !== []) {
			$out['in'] = $values;
		}

		return array_merge($out, $this->sentence(item: $item));
	}//end tab()

	/**
	 * A tab's part of the counted line over the tabs (`sentence`, `{count}` its rows) and its words per language.
	 *
	 * @param mixed $item The tab as stored.
	 *
	 * @return array<string, mixed> `sentence` and `sentences` when given, else empty.
	 *
	 * @spec openspec/changes/tab-counted-line/specs/portal-contribution-contract/spec.md#requirement-tabs-may-write-a-counted-line-over-a-table
	 */
	private function sentence(mixed $item): array {
		$sentence = '';
		if (is_array($item) === true) {
			$sentence = $this->text(value: ($item['sentence'] ?? ''));
		}

		if ($sentence === '' || is_array($item) === false) {
			return [];
		}

		return array_filter(
			[
				'sentence'  => $sentence,
				'sentences' => $this->labels(labels: ($item['sentences'] ?? null)),
			],
			static fn (mixed $value): bool => $value !== []
		);
	}//end sentence()

	/**
	 * A tab's id and label, or null when either is missing or not well formed.
	 *
	 * @param mixed $item The tab as stored.
	 *
	 * @return array{id: string, label: string}|null The id and label.
	 */
	private function named(mixed $item): ?array {
		if (is_array($item) === false) {
			return null;
		}

		$id    = $this->text(value: ($item['id'] ?? ''));
		$label = $this->text(value: ($item['label'] ?? ''));
		if (preg_match(self::NAME, $id) !== 1 || $label === '') {
			return null;
		}

		return ['id' => $id, 'label' => $label];
	}//end named()

	/**
	 * A tab's labels per language: language codes with a non-empty text.
	 *
	 * @param mixed $labels The labels as stored.
	 *
	 * @return array<string, string> The labels.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function labels(mixed $labels): array {
		if (is_array($labels) === false) {
			return [];
		}

		$out = [];
		foreach ($labels as $locale => $text) {
			$text = $this->text(value: $text);
			if (is_string($locale) === true && preg_match(self::LOCALE, $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end labels()

	/**
	 * A tab's field values: non-empty texts, at most twenty.
	 *
	 * @param mixed $values The values as stored.
	 *
	 * @return array<int, string> The values.
	 */
	private function values(mixed $values): array {
		if (is_array($values) === false) {
			return [];
		}

		$texts = array_map(fn (mixed $value): string => $this->text(value: $value), $values);
		$kept  = array_values(array_filter($texts, static fn (string $value): bool => $value !== ''));

		return array_slice($kept, 0, self::MAX_VALUES);
	}//end values()

	/**
	 * A scalar as trimmed text of at most the text length.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text, or ''.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string) $value), 0, self::TEXT_LENGTH);
	}//end text()
}//end class
