<?php

/**
 * Portaliq Suggestion Words
 *
 * The words a text offers the spelling suggester: lower case, letters
 * only, at least three letters long.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Search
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
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Search;

/**
 * Splits a text into the words worth correcting.
 *
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
 */
final class SuggestionWords {

	/**
	 * Shorter words are not worth correcting.
	 */
	private const MIN_WORD_LENGTH = 3;

	/**
	 * The words of a text, lower case, letters only.
	 *
	 * @param string $text The text.
	 *
	 * @return list<string> The words, in order, repeats kept.
	 *
	 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/specs/portal-federated-search/spec.md#requirement-a-search-that-finds-little-offers-a-checked-correction-req-ssr-005
	 */
	public function wordsOf(string $text): array {
		$parts = preg_split('/[^\p{L}]+/u', mb_strtolower($text));
		if ($parts === false) {
			return [];
		}

		return array_values(
			array_filter(
				$parts,
				static fn (string $word): bool => mb_strlen($word) >= self::MIN_WORD_LENGTH
			)
		);
	}//end wordsOf()

}//end class
