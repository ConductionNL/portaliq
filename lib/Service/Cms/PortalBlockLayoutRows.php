<?php

/**
 * Portaliq Portal Block Layout Rows
 *
 * How a `collection` block's rows read when a portal draws its table as a
 * list (`display: list`, board zuidwaard/PtInvoices: "Al je facturen" in
 * the side column): a title, a line under it, and on the right an amount
 * over a status pill. Field names, sentences with `{field}` places and the
 * pill's tone per status, each held to a fixed shape; the sentences per
 * language under `translations`. Anything else is left out, never guessed.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-table-as-a-list
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a list layout's row keys to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-table-as-a-list
 */
class PortalBlockLayoutRows {

	/**
	 * The tones a status pill may take.
	 */
	public const TONES = ['neutral', 'success', 'warning', 'error'];

	/**
	 * At most this many statuses carry their own sentence or tone.
	 */
	private const MAX_STATUSES = 20;

	/**
	 * At most this many fields pick a row's sub line.
	 *
	 * @var integer
	 */
	private const MAX_PICK_FIELDS = 4;

	/**
	 * A sentence is at most this long.
	 */
	private const SENTENCE_LENGTH = 200;

	/**
	 * A field name.
	 */
	private const FIELD = '/^[A-Za-z][A-Za-z0-9_]*$/';

	/**
	 * A stored status value.
	 */
	private const STATUS = '/^[A-Za-z0-9][A-Za-z0-9_.-]{0,59}$/';

	/**
	 * A layout entry's `rows`, as the entry keeps them: `['rows' => keys]`,
	 * or empty when nothing usable is left.
	 *
	 * @param array<mixed> $entry The layout entry.
	 *
	 * @return array<string, array<string, mixed>> The entry's part.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-table-as-a-list
	 */
	public function forEntry(array $entry): array {
		$rows = $this->project(rows: ($entry['rows'] ?? null));
		if ($rows === []) {
			return [];
		}

		return ['rows' => $rows];
	}//end forEntry()

	/**
	 * The row keys, well formed: `{titleTemplate?, subtitleTemplate?,
	 * subtitleTemplates?, subtitleTemplateFields?, amountField?, statusField?,
	 * statusTones?, numbered?, translations?}`; empty when nothing usable is left.
	 *
	 * @param mixed $rows The entry's `rows`.
	 *
	 * @return array<string, mixed> The keys.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-table-as-a-list
	 */
	public function project(mixed $rows): array {
		if (is_array($rows) === false || array_is_list($rows) === true) {
			return [];
		}

		return array_merge(
			$this->sentences(words: $rows),
			$this->pickFields(rows: $rows),
			$this->valueFields(rows: $rows),
			$this->statusTones(rows: $rows),
			$this->numbering(rows: $rows),
			$this->translated(rows: $rows)
		);
	}//end project()

	/**
	 * The amount and status field names that are well formed.
	 *
	 * @param array<mixed> $rows The rows block as stored.
	 *
	 * @return array<string, string> The field names given.
	 */
	private function valueFields(array $rows): array {
		$out = [];
		foreach (['amountField', 'statusField'] as $key) {
			$field = $this->text(value: ($rows[$key] ?? ''));
			if (preg_match(self::FIELD, $field) === 1) {
				$out[$key] = $field;
			}
		}

		return $out;
	}//end valueFields()

	/**
	 * The tone of each status, when any is well formed.
	 *
	 * @param array<mixed> $rows The rows block as stored.
	 *
	 * @return array<string, array<string, string>> The tones under `statusTones`, or none.
	 */
	private function statusTones(array $rows): array {
		$tones = $this->byStatus(
			values: ($rows['statusTones'] ?? null),
			keep: fn (mixed $tone): ?string => $this->tone(value: $tone)
		);
		if ($tones === []) {
			return [];
		}

		return ['statusTones' => $tones];
	}//end statusTones()

	/**
	 * Whether the rows are numbered.
	 *
	 * @param array<mixed> $rows The rows block as stored.
	 *
	 * @return array<string, bool> `numbered` when switched on, or none.
	 */
	private function numbering(array $rows): array {
		if (($rows['numbered'] ?? null) === true) {
			return ['numbered' => true];
		}

		return [];
	}//end numbering()

	/**
	 * The translations of the rows block, when any are well formed.
	 *
	 * @param array<mixed> $rows The rows block as stored.
	 *
	 * @return array<string, mixed> The translations under `translations`, or none.
	 */
	private function translated(array $rows): array {
		$translations = $this->translations(translations: ($rows['translations'] ?? null));
		if ($translations === []) {
			return [];
		}

		return ['translations' => $translations];
	}//end translated()

	/**
	 * The sentences of one language: the title, the line and the line per status.
	 *
	 * @param array<mixed> $words The keys or one translation.
	 *
	 * @return array<string, mixed> The sentences given.
	 */
	private function sentences(array $words): array {
		$out = [];
		foreach (['titleTemplate', 'subtitleTemplate'] as $key) {
			$text = $this->sentence(value: ($words[$key] ?? ''));
			if ($text !== '') {
				$out[$key] = $text;
			}
		}

		return $out + $this->statusWords(words: $words);
	}//end sentences()

	/**
	 * `subtitleTemplateFields`: the fields whose value picks a `subtitleTemplates`
	 * entry, in order, each once, field names only, at most {@see self::MAX_PICK_FIELDS}.
	 *
	 * @param array<mixed> $rows The rows' keys.
	 *
	 * @return array<string, list<string>> The key, or nothing when no field is usable.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-write-its-sub-line-as-a-sentence-with-fields
	 */
	private function pickFields(array $rows): array {
		$fields = ($rows['subtitleTemplateFields'] ?? null);
		if (is_array($fields) === false || array_is_list($fields) === false) {
			return [];
		}

		$names = array_map(fn (mixed $field): string => $this->text(value: $field), $fields);
		$kept  = array_filter($names, fn (string $name): bool => preg_match(self::FIELD, $name) === 1);
		$kept  = array_slice(array_values(array_unique($kept)), 0, self::MAX_PICK_FIELDS);

		if ($kept === []) {
			return [];
		}

		return ['subtitleTemplateFields' => $kept];
	}//end pickFields()

	/**
	 * The words that differ per stored status: the line under the title and the chip.
	 *
	 * @param array<mixed> $words The keys or one translation.
	 *
	 * @return array<string, array<string, string>> The maps given, by key.
	 */
	private function statusWords(array $words): array {
		$maps = [
			'subtitleTemplates' => $this->byStatus(
				values: ($words['subtitleTemplates'] ?? null),
				keep: fn (mixed $text): ?string => $this->ownSentence(value: $text)
			),
			'statusLabels'      => $this->statusLabels(words: $words),
		];

		return array_filter($maps, static fn (array $map): bool => $map !== []);
	}//end statusWords()

	/**
	 * The chip's word per stored status, per language through `translations` (board commonground/PtStart).
	 *
	 * @param array<mixed> $words The keys or one translation.
	 *
	 * @return array<string, string> The words, by status.
	 *
	 * @spec openspec/changes/archive/2026-12-31-list-status-words-per-language/specs/portal-contribution-contract/spec.md#requirement-a-list-block-may-word-its-status-chips-per-language
	 */
	private function statusLabels(array $words): array {
		return $this->byStatus(
			values: ($words['statusLabels'] ?? null),
			keep: function (mixed $text): ?string {
				$word = $this->text(value: $text);
				if ($word === '' || mb_strlen($word) > 60) {
					return null;
				}

				return $word;
			}
		);
	}//end statusLabels()

	/**
	 * A map by stored status, each value kept by `$keep`.
	 *
	 * @param mixed    $values The map.
	 * @param callable $keep   The value to keep, or null to leave it out.
	 *
	 * @return array<string, string> The map, at most {@see self::MAX_STATUSES}.
	 */
	private function byStatus(mixed $values, callable $keep): array {
		if (is_array($values) === false || array_is_list($values) === true) {
			return [];
		}

		$out = [];
		foreach ($values as $status => $value) {
			$kept = $keep($value);
			if (preg_match(self::STATUS, (string) $status) === 1 && $kept !== null) {
				$out[(string) $status] = $kept;
			}

			if (count($out) === self::MAX_STATUSES) {
				break;
			}
		}

		return $out;
	}//end byStatus()

	/**
	 * The sentences per language code (en, en-GB).
	 *
	 * @param mixed $translations The entry's translations.
	 *
	 * @return array<string, array<string, mixed>> The translations.
	 */
	private function translations(mixed $translations): array {
		if (is_array($translations) === false) {
			return [];
		}

		$out = [];
		foreach ($translations as $locale => $words) {
			if (is_string($locale) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1 || is_array($words) === false) {
				continue;
			}

			$one = $this->sentences(words: $words);
			if ($one !== []) {
				$out[$locale] = $one;
			}
		}

		return $out;
	}//end translations()

	/**
	 * A known tone, or null.
	 *
	 * @param mixed $value The authored tone.
	 *
	 * @return string|null The tone.
	 */
	private function tone(mixed $value): ?string {
		if (in_array($value, self::TONES, true) === true) {
			return $value;
		}

		return null;
	}//end tone()

	/**
	 * A sentence, or null when empty.
	 *
	 * @param mixed $value The authored sentence.
	 *
	 * @return string|null The sentence.
	 */
	private function ownSentence(mixed $value): ?string {
		$text = $this->sentence(value: $value);
		if ($text === '') {
			return null;
		}

		return $text;
	}//end ownSentence()

	/**
	 * A sentence as trimmed text of at most {@see self::SENTENCE_LENGTH}, or ''.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return string The sentence.
	 */
	private function sentence(mixed $value): string {
		return mb_substr($this->text(value: $value), 0, self::SENTENCE_LENGTH);
	}//end sentence()

	/**
	 * A scalar as trimmed text; anything else as empty.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end text()
}//end class
