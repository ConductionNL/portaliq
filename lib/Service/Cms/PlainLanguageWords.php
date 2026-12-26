<?php

/**
 * Plain Language Words
 *
 * A map of words per language ({en: "...", en-GB: "..."}), kept as it is and
 * cut to length; anything else is not one.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Reads a map of words per language.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
 */
final class PlainLanguageWords {

	/**
	 * A language code (en, nl, en-GB).
	 */
	private const LANGUAGE = '/^[a-z]{2}(-[A-Z]{2})?$/';

	/**
	 * The most characters one word keeps.
	 */
	private const LENGTH = 80;

	/**
	 * A map of words per language (`{en: "...", en-GB: "..."}`), or null for
	 * any other value.
	 *
	 * @param array<mixed> $given The map.
	 *
	 * @return array<string, string>|null The words per language.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
	 */
	public function read(array $given): ?array {
		$words = [];
		foreach ($given as $lang => $text) {
			if (self::isWord(lang: $lang, text: $text) === false) {
				return null;
			}

			$words[$lang] = mb_substr(trim($text), 0, self::LENGTH);
		}

		if ($words === []) {
			return null;
		}

		return $words;
	}//end read()

	/**
	 * Whether a key and value are a language code and its words.
	 *
	 * @param mixed $lang The key.
	 * @param mixed $text The value.
	 *
	 * @return bool True for a language code with a text.
	 */
	private static function isWord(mixed $lang, mixed $text): bool {
		return is_string($lang) === true && preg_match(self::LANGUAGE, $lang) === 1 && is_string($text) === true;
	}//end isWord()
}//end class
