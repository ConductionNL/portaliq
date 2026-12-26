<?php

/**
 * PortalBlockLayoutFieldWords: the words a block layout gives its fields.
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

use OCA\Portaliq\Service\Cms\PortalBlockLayoutFieldWords;
use PHPUnit\Framework\TestCase;

/**
 * The own words of the fields of a block layout.
 */
class PortalBlockLayoutFieldWordsTest extends TestCase {
	/**
	 * A field keeps its label, per-language labels, note, render and value words.
	 *
	 * @return void
	 */
	public function testKeepsTheWordsOfAField(): void {
		$own = [
			'label'  => ' Status ',
			'labels' => ['nl' => 'Status', 'en-GB' => 'State', 'bad' => 'x', 'fr' => ''],
			'note'   => 'Only the last change',
			'notes'  => ['nl' => 'Alleen de laatste wijziging'],
			'render' => 'date',
			'values' => ['open' => 'Open', 'done' => ['nl' => 'Klaar', 'en' => 'Done'], 'blank' => ' '],
		];

		$out = (new PortalBlockLayoutFieldWords())->forWords(words: ['status' => $own]);

		$this->assertSame(
			expected: [
				'status' => [
					'label'  => 'Status',
					'labels' => ['nl' => 'Status', 'en-GB' => 'State'],
					'note'   => 'Only the last change',
					'notes'  => ['nl' => 'Alleen de laatste wijziging'],
					'render' => 'date',
					'values' => ['open' => 'Open', 'done' => ['nl' => 'Klaar', 'en' => 'Done']],
				],
			],
			actual: $out
		);
	}//end testKeepsTheWordsOfAField()

	/**
	 * A render the portal does not know, and a text over 120 characters, are dropped.
	 *
	 * @return void
	 */
	public function testDropsAnUnknownRenderAndATooLongText(): void {
		$own = ['render' => 'html', 'label' => str_repeat('x', 121), 'note' => str_repeat('x', 120)];

		$out = (new PortalBlockLayoutFieldWords())->forWords(words: ['when' => $own]);

		$this->assertSame(expected: ['when' => ['note' => str_repeat('x', 120)]], actual: $out);
	}//end testDropsAnUnknownRenderAndATooLongText()

	/**
	 * A field without any word, with a bad name or with a non-map is left out.
	 *
	 * @return void
	 */
	public function testLeavesOutFieldsWithoutWords(): void {
		$words = new PortalBlockLayoutFieldWords();

		$out = $words->forWords(words: ['empty' => [], '9bad' => ['label' => 'x'], 'text' => 'label', 'ok' => ['label' => 'Ok']]);

		$this->assertSame(expected: ['ok' => ['label' => 'Ok']], actual: $out);
		$this->assertSame(expected: [], actual: $words->forWords(words: [['label' => 'x']]));
		$this->assertSame(expected: [], actual: $words->forWords(words: 'label'));
	}//end testLeavesOutFieldsWithoutWords()

	/**
	 * At most twenty fields and thirty values per field are kept.
	 *
	 * @return void
	 */
	public function testCapsFieldsAndValues(): void {
		$fields = [];
		foreach (range(1, 25) as $number) {
			$fields['f'.$number] = ['label' => 'Field '.$number];
		}
		$values = [];
		foreach (range(1, 40) as $number) {
			$values['v'.$number] = 'Value '.$number;
		}

		$words = new PortalBlockLayoutFieldWords();

		$this->assertCount(expectedCount: 20, haystack: $words->forWords(words: $fields));
		$this->assertCount(expectedCount: 30, haystack: $words->forWords(words: ['f' => ['values' => $values]])['f']['values']);
	}//end testCapsFieldsAndValues()
}//end class
