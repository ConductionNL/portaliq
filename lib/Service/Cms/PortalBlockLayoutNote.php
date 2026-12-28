<?php

/**
 * Portaliq Portal Block Layout Note
 *
 * The note a form step of a portal's block layout may carry (board
 * conduction/PtCredentialRotate, "Wat er daarna gebeurt"): a title, a text and at
 * most eight lines, with the words per language. Anything else is left out.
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
 * Holds a step's note to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutNote {
	/**
	 * A language key: `nl`, `en`, `en-GB`.
	 */
	private const LOCALE = '/^[a-z]{2}(-[A-Za-z]{2})?$/';

	/**
	 * The longest a title, text or line may be.
	 */
	private const TEXT_LENGTH = 240;

	/**
	 * The most lines a step's note may carry.
	 */
	private const NOTE_ITEMS = 8;

	/**
	 * A step's note, `{title, text, items}` and its words per language, as `['note' => ...]`.
	 *
	 * @param mixed $note The note as stored.
	 *
	 * @return array<string, array<string, mixed>> `['note' => ...]`, or empty without words.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function keep(mixed $note): array {
		if (is_array($note) === false) {
			return [];
		}

		$kept = $this->words(raw: $note);
		$per  = $this->translations(note: $note);
		if ($per !== []) {
			$kept['translations'] = $per;
		}

		if ($kept === []) {
			return [];
		}

		return ['note' => $kept];
	}//end keep()

	/**
	 * The words of a note per language, for the language keys that are well formed.
	 *
	 * @param array<mixed> $note The note as stored.
	 *
	 * @return array<string, array<string, mixed>> The words by language, empty when there are none.
	 */
	private function translations(array $note): array {
		$all = ($note['translations'] ?? null);
		if (is_array($all) === false) {
			return [];
		}

		$per = [];
		foreach ($all as $locale => $words) {
			$own = $this->wordsOfLocale(locale: $locale, words: $words);
			if ($own !== []) {
				$per[$locale] = $own;
			}
		}

		return $per;
	}//end translations()

	/**
	 * The words stored for one language key, or none when the key or the words are malformed.
	 *
	 * @param mixed $locale The language key.
	 * @param mixed $words  The words stored under it.
	 *
	 * @return array<string, mixed> The words.
	 */
	private function wordsOfLocale(mixed $locale, mixed $words): array {
		if (is_string($locale) === false || preg_match(self::LOCALE, $locale) !== 1 || is_array($words) === false) {
			return [];
		}

		return $this->words(raw: $words);
	}//end wordsOfLocale()

	/**
	 * The words of one note: title, text and at most eight lines.
	 *
	 * @param array<mixed> $raw The note or its translation as stored.
	 *
	 * @return array<string, mixed> The words, empty when there are none.
	 */
	private function words(array $raw): array {
		$out = [];
		foreach (['title', 'text'] as $key) {
			$text = $this->text(value: ($raw[$key] ?? ''));
			if ($text !== '') {
				$out[$key] = $text;
			}
		}

		$items = $this->lines(raw: $raw);
		if ($items !== []) {
			$out['items'] = $items;
		}

		return $out;
	}//end words()

	/**
	 * The lines of a note, blanks dropped, at most eight.
	 *
	 * @param array<mixed> $raw The note or its translation as stored.
	 *
	 * @return array<int, string> The lines.
	 */
	private function lines(array $raw): array {
		$lines = ($raw['items'] ?? null);
		if (is_array($lines) === false) {
			return [];
		}

		$items = array_values(array_filter(array_map(fn (mixed $item): string => $this->text(value: $item), $lines)));
		return array_slice($items, 0, self::NOTE_ITEMS);
	}//end lines()

	/**
	 * One text, trimmed and cut to length; empty for anything but a scalar.
	 *
	 * @param mixed $value The stored value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		$plain = '';
		if (is_scalar($value) === true) {
			$plain = (string) $value;
		}

		return mb_substr(trim($plain), 0, self::TEXT_LENGTH);
	}//end text()
}//end class
