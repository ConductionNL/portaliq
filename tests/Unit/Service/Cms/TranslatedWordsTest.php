<?php

/**
 * Tests for TranslatedWords.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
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

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\TranslatedWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TranslatedWords::class)]
class TranslatedWordsTest extends TestCase {

	/**
	 * Keeps only what the entry's own cleaning leaves: the words it returns, under the language they came with.
	 *
	 * @return void
	 */
	public function testEachLanguageKeepsWhatTheCleaningReturns(): void {
		$clean = static fn (array $words): array => array_filter(array_map('strval', $words), static fn (string $w): bool => $w !== '');

		$kept = (new TranslatedWords())->keep(
			translations: ['nl' => ['title' => 'Titel', 'text' => ''], 'en-GB' => ['title' => 'Title']],
			clean: $clean
		);

		$this->assertSame(['nl' => ['title' => 'Titel'], 'en-GB' => ['title' => 'Title']], $kept);
	}//end testEachLanguageKeepsWhatTheCleaningReturns()

	/**
	 * A language with nothing left, a tag that is not xx or xx-XX, a numeric key and words that are not a list are dropped.
	 *
	 * @return void
	 */
	public function testMalformedEntriesAreDropped(): void {
		$clean = static fn (array $words): array => $words;

		$kept = (new TranslatedWords())->keep(
			translations: ['nl' => [], 'english' => ['a' => 'b'], 'EN' => ['a' => 'b'], 'de_DE' => ['a' => 'b'], 0 => ['a' => 'b'], 'fr' => 'text', 'de' => ['a' => 'b']],
			clean: $clean
		);

		$this->assertSame(['de' => ['a' => 'b']], $kept);
	}//end testMalformedEntriesAreDropped()

	/**
	 * Anything but a list of translations reads as none.
	 *
	 * @return void
	 */
	public function testANonListReadsAsNone(): void {
		$clean = static fn (array $words): array => $words;

		$this->assertSame([], (new TranslatedWords())->keep(translations: null, clean: $clean));
		$this->assertSame([], (new TranslatedWords())->keep(translations: 'nl', clean: $clean));
	}//end testANonListReadsAsNone()
}//end class
