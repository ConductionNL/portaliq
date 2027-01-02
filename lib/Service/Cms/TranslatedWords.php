<?php

/**
 * The per-language words of a portal CMS entry.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-content-must-be-served-in-the-language-the-visitor-asked-for
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use Closure;

/**
 * Keeps the `translations` of an entry that are well-formed: a language tag as the key and words that survive the entry's own cleaning.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-content-must-be-served-in-the-language-the-visitor-asked-for
 */
class TranslatedWords {

	/**
	 * The words per language tag, each cleaned by the entry's own rule.
	 *
	 * A tag that is not `xx` or `xx-XX`, words that are not a list and a language with no words left are dropped.
	 *
	 * @param mixed                                   $translations The entry's `translations`.
	 * @param Closure(array<string, mixed>): array<string, string> $clean The entry's cleaning of one language's words.
	 *
	 * @return array<string, array<string, string>> The translations, by language tag.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-content-must-be-served-in-the-language-the-visitor-asked-for
	 */
	public function keep(mixed $translations, Closure $clean): array {
		if (is_array($translations) === false) {
			return [];
		}

		$out = [];
		foreach ($translations as $locale => $words) {
			if (is_string($locale) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1 || is_array($words) === false) {
				continue;
			}

			$one = $clean($words);
			if ($one !== []) {
				$out[$locale] = $one;
			}
		}

		return $out;
	}//end keep()
}//end class
