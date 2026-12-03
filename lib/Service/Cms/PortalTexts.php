<?php

/**
 * Portaliq Portal Texts (a portal words the site's own strings)
 *
 * A portal may give the site's own strings its own words, per language: the
 * key is the string's English source text, the value what this portal shows
 * instead. A portal that speaks to its visitors with "je" uses it for the
 * strings the site words with "u". Only text reaches a visitor: a language
 * code that is not one, a key or value that is not text, or one that is too
 * long, is left out.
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
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's own wording of the site's strings to a fixed shape.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
 */
class PortalTexts {

	/**
	 * At most this many strings per language.
	 */
	private const MAX_PER_LANGUAGE = 200;

	/**
	 * At most this many characters in a key or a value.
	 */
	private const MAX_LENGTH = 1000;

	/**
	 * A language code: `nl`, `en`, `nl-be`.
	 */
	private const LANGUAGE = '/^[a-z]{2}(-[a-z]{2})?$/';

	/**
	 * The portal's wording, by lower-case language code and then by English source string.
	 *
	 * @param mixed $texts The authored `texts`.
	 *
	 * @return array<string, array<string, string>> The wording; [] when there is none.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
	 */
	public function project(mixed $texts): array {
		if (is_array($texts) === false) {
			return [];
		}

		$out = [];
		foreach ($texts as $language => $strings) {
			$code = strtolower(trim((string)$language));
			if (preg_match(self::LANGUAGE, $code) !== 1) {
				continue;
			}

			$kept = $this->strings(strings: $strings);
			if ($kept !== []) {
				$out[$code] = $kept;
			}
		}

		return $out;
	}//end project()

	/**
	 * The strings of one language that are text on both sides and not too long.
	 *
	 * @param mixed $strings The authored strings of one language.
	 *
	 * @return array<string, string> The kept strings.
	 */
	private function strings(mixed $strings): array {
		if (is_array($strings) === false) {
			return [];
		}

		$kept = [];
		foreach ($strings as $key => $value) {
			if (count($kept) >= self::MAX_PER_LANGUAGE) {
				break;
			}

			if ($this->isText(value: $key) === false || $this->isText(value: $value) === false) {
				continue;
			}

			$kept[(string)$key] = trim((string)$value);
		}

		return $kept;
	}//end strings()

	/**
	 * Whether a value is non-empty text of at most the maximum length.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isText(mixed $value): bool {
		if (is_string($value) === false) {
			return false;
		}

		$text = trim($value);
		return $text !== '' && mb_strlen($text) <= self::MAX_LENGTH;
	}//end isText()
}//end class
