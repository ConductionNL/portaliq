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
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
class PortalBlockLayoutFieldWordsTest extends TestCase {

	/**
	 * The ticket details on Mijn Conduction read the reported moment as the board words it.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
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
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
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
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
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
}//end class
