<?php

/**
 * Portaliq Portal Block Layout Field Words
 *
 * A detail block's own label and render per field (board conduction/PtTicket
 * reads pipelinq's 'Ingediend 18-12-2026' as 'Gemeld 9 december, 11:20'):
 * plain field names, each with a label, labels per language and a known
 * render. Anything else is left out, never guessed.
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
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps a detail block's field words.
 *
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
class PortalBlockLayoutFieldWords {

	/**
	 * A plain field name.
	 */
	private const FIELD = '/^[A-Za-z_][A-Za-z0-9_]{0,79}$/';

	/**
	 * The most fields one block words.
	 */
	private const MAX_FIELDS = 20;

	/**
	 * The longest label.
	 */
	private const TEXT_LENGTH = 120;

	/**
	 * The renders a detail block may give one of its fields.
	 *
	 * @var list<string>
	 */
	private const FIELD_RENDERS = ['text', 'date', 'datetime', 'moment'];

	/**
	 * The most stored values one field words.
	 */
	private const MAX_VALUES = 30;

	/**
	 * A detail block's own label and render per field (board conduction/PtTicket
	 * 'Gemeld 9 december, 11:20'): per plain field name a `label`, `labels` per
	 * language and a `render` of text, date, datetime or moment, each only when
	 * usable, at most twenty fields.
	 *
	 * @param mixed $words The fieldWords as stored.
	 *
	 * @return array<string, array<string, mixed>> The words kept.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	public function forWords(mixed $words): array {
		if (is_array($words) === false || array_is_list($words) === true) {
			return [];
		}

		$kept = [];
		foreach ($words as $field => $own) {
			if ($this->isFieldEntry(field: $field, own: $own) === false) {
				continue;
			}

			$one = $this->oneFieldWords(own: $own);
			if ($one !== []) {
				$kept[$field] = $one;
			}
		}

		return array_slice($kept, 0, self::MAX_FIELDS, true);
	}//end forWords()

	/**
	 * Whether a key is a field name and its words are an array.
	 *
	 * @param mixed $field The key as stored.
	 * @param mixed $own   The field's words as stored.
	 *
	 * @return bool
	 */
	private function isFieldEntry(mixed $field, mixed $own): bool {
		if (is_string($field) === false || preg_match(self::FIELD, $field) !== 1) {
			return false;
		}

		return is_array($own) === true;
	}//end isFieldEntry()

	/**
	 * One field's label, labels per language, render, the note under a
	 * paused meter (`note`, `notes` per language) and the words per stored
	 * value (`values`), each only when usable.
	 *
	 * @param array<mixed> $own The field's words as stored.
	 *
	 * @return array<string, mixed> The words kept.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	private function oneFieldWords(array $own): array {
		$out = [
			'label'  => $this->text(value: ($own['label'] ?? '')),
			'labels' => $this->perLanguage(texts: ($own['labels'] ?? null)),
			'note'   => $this->text(value: ($own['note'] ?? '')),
			'notes'  => $this->perLanguage(texts: ($own['notes'] ?? null)),
			'render' => $this->render(render: ($own['render'] ?? null)),
			'values' => $this->valueWords(values: ($own['values'] ?? null)),
		];

		return array_filter($out, static fn (mixed $word): bool => $word !== '' && $word !== []);
	}//end oneFieldWords()

	/**
	 * A field's render when it is one a detail block may give, else ''.
	 *
	 * @param mixed $render The render as stored.
	 *
	 * @return string The render, or ''.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	private function render(mixed $render): string {
		if (in_array($render, self::FIELD_RENDERS, true) === false) {
			return '';
		}

		return $render;
	}//end render()

	/**
	 * The portal's word per stored value of a field (board conduction/PtTicket
	 * reads pipelinq's 'Wacht op je reactie' as 'Wacht op jou'): per value a
	 * label, or labels per language, at most MAX_VALUES values.
	 *
	 * @param mixed $values The values as stored.
	 *
	 * @return array<string, mixed> Per value its label, or its labels per language.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	private function valueWords(mixed $values): array {
		if (is_array($values) === false || array_is_list($values) === true) {
			return [];
		}

		$out = [];
		foreach ($values as $value => $stored) {
			$entry = $this->valueEntry(value: $value, stored: $stored);
			if ($entry === null) {
				continue;
			}

			$out[$entry['key']] = $entry['word'];

			if (count($out) === self::MAX_VALUES) {
				break;
			}
		}

		return $out;
	}//end valueWords()

	/**
	 * One value's key and words, or null when it has no key or no words.
	 *
	 * @param mixed $value  The value as stored.
	 * @param mixed $stored The value's words as stored.
	 *
	 * @return array{key: string, word: array<string, string>|string}|null
	 */
	private function valueEntry(mixed $value, mixed $stored): ?array {
		$key = $this->text(value: (string) $value);
		if ($key === '') {
			return null;
		}

		$word = $this->wordOf(stored: $stored);
		if ($word === '' || $word === []) {
			return null;
		}

		return ['key' => $key, 'word' => $word];
	}//end valueEntry()

	/**
	 * The words for one stored value: texts per language for an array, else plain text.
	 *
	 * @param mixed $stored The value's words as stored.
	 *
	 * @return array<string, string>|string
	 */
	private function wordOf(mixed $stored): array|string {
		if (is_array($stored) === true) {
			return $this->perLanguage(texts: $stored);
		}

		return $this->text(value: $stored);
	}//end wordOf()

	/**
	 * Texts per language ('en', 'en-GB'), each kept only when it is usable text.
	 *
	 * @param mixed $texts The texts as stored.
	 *
	 * @return array<string, string> The texts.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	private function perLanguage(mixed $texts): array {
		if (is_array($texts) === false) {
			return [];
		}

		$out = [];
		foreach ($texts as $locale => $text) {
			$text = $this->text(value: $text);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end perLanguage()

	/**
	 * A string as trimmed text, '' when it is too long or no string.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	private function text(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		$text = trim($value);
		if (mb_strlen($text) > self::TEXT_LENGTH) {
			return '';
		}

		return $text;
	}//end text()
}//end class
