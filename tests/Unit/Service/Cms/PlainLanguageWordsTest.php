<?php

/**
 * PlainLanguageWords: a map of words per language.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainLanguageWords;
use PHPUnit\Framework\TestCase;

/**
 * The words per language of a fact said in words.
 */
class PlainLanguageWordsTest extends TestCase {
	/**
	 * A map of language codes keeps its words, trimmed.
	 *
	 * @return void
	 */
	public function testKeepsTrimmedWordsPerLanguage(): void {
		$given = ['nl' => '  Gehost in Nederland ', 'en-GB' => 'Hosted in the Netherlands'];
		$words = (new PlainLanguageWords())->read(given: $given);

		$this->assertSame(expected: ['nl' => 'Gehost in Nederland', 'en-GB' => 'Hosted in the Netherlands'], actual: $words);
	}//end testKeepsTrimmedWordsPerLanguage()

	/**
	 * A word is cut at eighty characters.
	 *
	 * @return void
	 */
	public function testCutsAWordAtEightyCharacters(): void {
		$words = (new PlainLanguageWords())->read(given: ['en' => str_repeat('é', 120)]);

		$this->assertSame(expected: 80, actual: mb_strlen($words['en']));
	}//end testCutsAWordAtEightyCharacters()

	/**
	 * An empty map, a bad language code or a non-text word is refused whole.
	 *
	 * @return void
	 */
	public function testRefusesWhatIsNotAMapOfWords(): void {
		$reader = new PlainLanguageWords();

		$this->assertNull(actual: $reader->read(given: []));
		$this->assertNull(actual: $reader->read(given: ['english' => 'Yes']));
		$this->assertNull(actual: $reader->read(given: ['en' => 'Yes', 'nl' => 5]));
		$this->assertNull(actual: $reader->read(given: ['Yes']));
	}//end testRefusesWhatIsNotAMapOfWords()
}//end class
