<?php

/**
 * Portaliq Portal Block Layout Note Test
 *
 * @category Test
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

use OCA\Portaliq\Service\Cms\PortalBlockLayoutNote;
use PHPUnit\Framework\TestCase;

/**
 * A step's note keeps a title, a text, eight lines at most and its words per language.
 */
class PortalBlockLayoutNoteTest extends TestCase {
	/**
	 * Words, lines and translations are kept; extra lines and bad locale keys are not.
	 *
	 * @return void
	 */
	public function testTheNoteKeepsItsWordsLinesAndTranslations(): void {
		$lines = [];
		for ($i = 1; $i <= 10; $i++) {
			$lines[] = 'Line ' . $i;
		}

		$out = (new PortalBlockLayoutNote())->keep(
			note: [
				'title'        => '  Wat er daarna gebeurt ',
				'items'        => $lines,
				'translations' => [
					'en'      => ['title' => 'What happens next', 'items' => ['One', '', 5]],
					'not-a-locale' => ['title' => 'Dropped'],
					'nl'      => 'not an array',
				],
			]
		);

		$this->assertSame(expected: 'Wat er daarna gebeurt', actual: $out['note']['title']);
		$this->assertCount(expectedCount: 8, haystack: $out['note']['items']);
		$this->assertSame(expected: ['en'], actual: array_keys($out['note']['translations']));
		$this->assertSame(expected: ['One', '5'], actual: $out['note']['translations']['en']['items']);
	}//end testTheNoteKeepsItsWordsLinesAndTranslations()

	/**
	 * A note without words, or one that is not an array, leaves nothing.
	 *
	 * @return void
	 */
	public function testANoteWithoutWordsLeavesNothing(): void {
		$note = new PortalBlockLayoutNote();
		$this->assertSame(expected: [], actual: $note->keep(note: 'text'));
		$this->assertSame(expected: [], actual: $note->keep(note: ['title' => ' ', 'items' => []]));
	}//end testANoteWithoutWordsLeavesNothing()
}//end class
