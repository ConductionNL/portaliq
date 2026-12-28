<?php

/**
 * Tests for a detail block's own label and render per field (fieldWords).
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
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutFieldWords;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
class PortalBlockLayoutFieldWordsTest extends TestCase {

	/**
	 * The ticket details on Mijn Conduction read the reported moment as the board words it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	public function testTheTicketDetailsReadTheReportedMomentAsTheBoardWordsIt(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'fieldWords' => [
						'occurredAt' => ['label' => 'Gemeld', 'labels' => ['en' => 'Reported'], 'render' => 'moment'],
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'fieldWords' => [
						'occurredAt' => ['label' => 'Gemeld', 'labels' => ['en' => 'Reported'], 'render' => 'moment'],
					],
				],
			],
			actual: $layout,
		);
	}//end testTheTicketDetailsReadTheReportedMomentAsTheBoardWordsIt()

	/**
	 * Bad field words are left out: a field name with a space, words that are no map,
	 * an unknown render, a blank label, a label per language that is no text, and a list.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	public function testBadFieldWordsAreLeftOut(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'fieldWords' => [
						'not a field' => ['label' => 'X'],
						'status'      => 'Status',
						'priority'    => ['render' => 'html', 'label' => '  '],
						'category'    => ['labels' => ['en' => 7, 'english' => 'Kind'], 'render' => 'date'],
					],
				],
				['type' => 'detail', 'collection' => 'clientRequests', 'fieldWords' => [['label' => 'X']], 'order' => 1],
				['type' => 'steps', 'collection' => 'clientRequests', 'fieldWords' => ['occurredAt' => ['render' => 'moment']], 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'fieldWords' => ['category' => ['render' => 'date']],
				],
				['type' => 'detail', 'collection' => 'clientRequests', 'order' => 1],
				['type' => 'steps', 'collection' => 'clientRequests', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testBadFieldWordsAreLeftOut()

	/**
	 * A meter field keeps the portal's own sentence under a pause, per language
	 * (board conduction/PtTicket Afspraak); a blank or overlong note is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	public function testAMeterFieldKeepsItsPausedNote(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'fieldWords' => [
						'agreement' => [
							'note'  => 'De klok staat stil zolang het ticket op jou wacht.',
							'notes' => ['en' => 'The clock stands still while the ticket waits on you.'],
						],
						'status'    => ['note' => '   '],
						'priority'  => ['note' => str_repeat(string: 'x', times: 121)],
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'fieldWords' => [
						'agreement' => [
							'note'  => 'De klok staat stil zolang het ticket op jou wacht.',
							'notes' => ['en' => 'The clock stands still while the ticket waits on you.'],
						],
					],
				],
			],
			actual: $layout,
		);
	}//end testAMeterFieldKeepsItsPausedNote()

	/**
	 * A field keeps the portal's word per stored value, a text or texts per
	 * language (board conduction/PtTicket 'Wacht op jou'); a blank word, a
	 * word that is a list and a language tag that is none are left out.
	 *
	 * @return void
	 */
	public function testAFieldKeepsItsWordsPerValue(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'fieldWords' => [
						'status'   => [
							'values' => [
								'awaiting_customer' => ['nl' => 'Wacht op jou', 'en' => 'Waiting for you', 'not a tag' => 'x'],
								'resolved'          => 'Opgelost',
								'closed'            => '   ',
								'new'               => ['en' => ''],
							],
						],
						'priority' => ['values' => ['P1', 'P2']],
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'fieldWords' => [
						'status' => [
							'values' => [
								'awaiting_customer' => ['nl' => 'Wacht op jou', 'en' => 'Waiting for you'],
								'resolved'          => 'Opgelost',
							],
						],
					],
				],
			],
			actual: $layout,
		);
	}//end testAFieldKeepsItsWordsPerValue()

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
