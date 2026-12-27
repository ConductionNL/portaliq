<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutFieldWords;
use PHPUnit\Framework\TestCase;

/**
 * A detail block's own words per field: what is kept and what is dropped.
 *
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
class PortalBlockLayoutFieldWordsTest extends TestCase {

	/**
	 * Keep the words of a block's fields.
	 *
	 * @param mixed $words The fieldWords as stored.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function words(mixed $words): array {
		return (new PortalBlockLayoutFieldWords())->forWords($words);
	}//end words()

	/**
	 * Anything but a map of fields keeps nothing.
	 *
	 * @return void
	 */
	public function testNonMapsKeepNothing(): void {
		$this->assertSame([], $this->words(null));
		$this->assertSame([], $this->words('status'));
		$this->assertSame([], $this->words([]));
		$this->assertSame([], $this->words([['label' => 'Status']]));
	}//end testNonMapsKeepNothing()

	/**
	 * A field keeps its trimmed label and note and a render it may have.
	 *
	 * @return void
	 */
	public function testLabelNoteAndRenderAreKept(): void {
		$kept = $this->words(
			['reportedAt' => ['label' => '  Gemeld  ', 'note' => ' Pauze ', 'render' => 'moment']]
		);

		$this->assertSame(['reportedAt' => ['label' => 'Gemeld', 'note' => 'Pauze', 'render' => 'moment']], $kept);
	}//end testLabelNoteAndRenderAreKept()

	/**
	 * Every render the contract allows is kept and any other is dropped.
	 *
	 * @return void
	 */
	public function testOnlyTheAllowedRendersAreKept(): void {
		foreach (['text', 'date', 'datetime', 'moment'] as $render) {
			$this->assertSame(['f' => ['render' => $render]], $this->words(['f' => ['render' => $render]]));
		}

		$this->assertSame([], $this->words(['f' => ['render' => 'html']]));
		$this->assertSame([], $this->words(['f' => ['render' => 5]]));
	}//end testOnlyTheAllowedRendersAreKept()

	/**
	 * Labels and notes per language keep usable locales and usable text only.
	 *
	 * @return void
	 */
	public function testLabelsPerLanguageKeepUsableLocales(): void {
		$kept = $this->words(
			[
				'f' => [
					'labels' => ['nl' => ' Gemeld ', 'en-GB' => 'Reported', 'dutch' => 'x', 'en_US' => 'x', 'fr' => '', 'de' => 5],
					'notes'  => ['nl' => 'Pauze', 'EN' => 'x'],
				],
			]
		);

		$this->assertSame(['nl' => 'Gemeld', 'en-GB' => 'Reported'], $kept['f']['labels']);
		$this->assertSame(['nl' => 'Pauze'], $kept['f']['notes']);
	}//end testLabelsPerLanguageKeepUsableLocales()

	/**
	 * A text of 120 characters is kept; a longer one, a blank one or a non-string is dropped.
	 *
	 * @return void
	 */
	public function testTextLengthIsBounded(): void {
		$this->assertSame(['f' => ['label' => str_repeat('é', 120)]], $this->words(['f' => ['label' => str_repeat('é', 120)]]));
		$this->assertSame([], $this->words(['f' => ['label' => str_repeat('a', 121)]]));
		$this->assertSame([], $this->words(['f' => ['label' => '   ']]));
		$this->assertSame([], $this->words(['f' => ['label' => 12]]));
	}//end testTextLengthIsBounded()

	/**
	 * The word per stored value is kept as a label or as labels per language.
	 *
	 * @return void
	 */
	public function testValueWordsAreKept(): void {
		$kept = $this->words(
			[
				'status' => [
					'values' => [
						'waiting' => 'Wacht op jou',
						'closed'  => ['nl' => 'Gesloten', 'en' => 'Closed', 'xx1' => 'bad'],
						'empty'   => '',
						'nothing' => ['xx1' => 'bad'],
						''        => 'no key',
					],
				],
			]
		);

		$this->assertSame(
			['waiting' => 'Wacht op jou', 'closed' => ['nl' => 'Gesloten', 'en' => 'Closed']],
			$kept['status']['values']
		);
	}//end testValueWordsAreKept()

	/**
	 * A list of values, or values that all drop out, keep no `values` key.
	 *
	 * @return void
	 */
	public function testNoValuesKeyWithoutUsableValues(): void {
		$this->assertSame([], $this->words(['f' => ['values' => ['a', 'b']]]));
		$this->assertSame([], $this->words(['f' => ['values' => ['a' => '']]]));
		$this->assertSame([], $this->words(['f' => ['values' => 'a']]));
	}//end testNoValuesKeyWithoutUsableValues()

	/**
	 * At most 30 values are kept per field, the first 30 in order.
	 *
	 * @return void
	 */
	public function testAtMostThirtyValuesPerField(): void {
		$values = [];
		for ($i = 1; $i <= 35; $i++) {
			$values['v'.$i] = 'word '.$i;
		}

		$kept = $this->words(['f' => ['values' => $values]])['f']['values'];

		$this->assertCount(30, $kept);
		$this->assertArrayHasKey('v30', $kept);
		$this->assertArrayNotHasKey('v31', $kept);
	}//end testAtMostThirtyValuesPerField()

	/**
	 * Fields with a bad name, non-array words or no usable word are dropped.
	 *
	 * @return void
	 */
	public function testBadFieldsAreDropped(): void {
		$kept = $this->words(
			[
				'good'      => ['label' => 'Goed'],
				'1bad'      => ['label' => 'x'],
				'has space' => ['label' => 'x'],
				'scalar'    => 'Label',
				'unusable'  => ['label' => '', 'render' => 'html'],
				'_ok'       => ['label' => 'Ook goed'],
			]
		);

		$this->assertSame(['good' => ['label' => 'Goed'], '_ok' => ['label' => 'Ook goed']], $kept);
		$this->assertSame([], $this->words([str_repeat('a', 81) => ['label' => 'x']]));
		$this->assertCount(1, $this->words([str_repeat('a', 80) => ['label' => 'x']]));
	}//end testBadFieldsAreDropped()

	/**
	 * At most 20 fields are kept, the first 20 in order.
	 *
	 * @return void
	 */
	public function testAtMostTwentyFields(): void {
		$words = [];
		for ($i = 1; $i <= 25; $i++) {
			$words['f'.$i] = ['label' => 'Field '.$i];
		}

		$kept = $this->words($words);

		$this->assertCount(20, $kept);
		$this->assertArrayHasKey('f20', $kept);
		$this->assertArrayNotHasKey('f21', $kept);
	}//end testAtMostTwentyFields()
}//end class
