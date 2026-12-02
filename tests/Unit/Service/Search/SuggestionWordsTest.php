<?php

/**
 * SuggestionWords: the words of a text are lower case letters, three or more.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Search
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

namespace OCA\Portaliq\Tests\Unit\Service\Search;

use OCA\Portaliq\Service\Search\SuggestionWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Splits a text into the words worth correcting.
 */
#[CoversClass(SuggestionWords::class)]
final class SuggestionWordsTest extends TestCase {

	/**
	 * Lower case, letters only, at least three letters, in order.
	 *
	 * @return void
	 */
	public function testWordsAreLowerCaseLettersOfThreeOrMore(): void {
		$this->assertSame(
			expected: ['café', 'één', 'wet', 'open', 'overheid'],
			actual: (new SuggestionWords())->wordsOf(text: 'Café één, de Wet open-overheid 2026 a')
		);
	}//end testWordsAreLowerCaseLettersOfThreeOrMore()
}//end class
