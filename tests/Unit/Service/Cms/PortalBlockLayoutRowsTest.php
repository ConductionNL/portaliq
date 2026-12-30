<?php

/**
 * PortalBlockLayoutRows: the `rows` part of a block's layout entry.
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

use OCA\Portaliq\Service\Cms\PortalBlockLayoutRows;
use PHPUnit\Framework\TestCase;

/**
 * Projects a layout entry's `rows` words.
 *
 * @covers \OCA\Portaliq\Service\Cms\PortalBlockLayoutRows
 */
final class PortalBlockLayoutRowsTest extends TestCase {

	/**
	 * An entry without a rows map projects nothing.
	 *
	 * @return void
	 */
	public function testAnEntryWithoutRowsProjectsNothing(): void {
		$rows = new PortalBlockLayoutRows();
		$this->assertSame([], $rows->forEntry([]));
		$this->assertSame([], $rows->forEntry(['rows' => ['a', 'b']]));
	}//end testAnEntryWithoutRowsProjectsNothing()

	/**
	 * Sentences, fields, tones and translations are kept; bad ones dropped.
	 *
	 * @return void
	 */
	public function testProjectsTheWordsThatAreValid(): void {
		$out = (new PortalBlockLayoutRows())->forEntry(
			[
				'rows' => [
					'titleTemplate'     => ' Invoice {number} ',
					'subtitleTemplates' => ['paid' => 'Paid', 'open' => '   ', '-bad' => 'x'],
					'amountField'       => 'amount',
					'statusField'       => '1bad',
					'statusTones'       => ['paid' => 'success', 'open' => 'purple'],
					'translations'      => [
						'nl'      => ['titleTemplate' => 'Factuur'],
						'xx-yyy'  => ['titleTemplate' => 'Dropped'],
						'de'      => 'not words',
						'fr'      => ['titleTemplate' => ''],
					],
				],
			]
		);

		$this->assertSame(
			[
				'rows' => [
					'titleTemplate'     => 'Invoice {number}',
					'subtitleTemplates' => ['paid' => 'Paid'],
					'amountField'       => 'amount',
					'statusTones'       => ['paid' => 'success'],
					'translations'      => ['nl' => ['titleTemplate' => 'Factuur']],
				],
			],
			$out
		);
	}//end testProjectsTheWordsThatAreValid()

	/**
	 * Translations that are not a map are ignored.
	 *
	 * @return void
	 */
	public function testNonArrayTranslationsAreIgnored(): void {
		$this->assertSame(
			['titleTemplate' => 'Invoice'],
			(new PortalBlockLayoutRows())->project(['titleTemplate' => 'Invoice', 'translations' => 'nl'])
		);
	}//end testNonArrayTranslationsAreIgnored()

	/**
	 * No more than twenty statuses keep a tone.
	 *
	 * @return void
	 */
	public function testStopsAtTwentyStatuses(): void {
		$tones = [];
		for ($i = 1; $i <= 25; $i++) {
			$tones['s'.$i] = 'warning';
		}

		$out = (new PortalBlockLayoutRows())->project(['statusTones' => $tones]);

		$this->assertCount(20, $out['statusTones']);
		$this->assertArrayHasKey('s20', $out['statusTones']);
		$this->assertArrayNotHasKey('s21', $out['statusTones']);
	}//end testStopsAtTwentyStatuses()

	/**
	 * The chip's words per status stay, also per language; an empty, overlong or badly keyed word goes.
	 *
	 * @return void
	 */
	public function testKeepsStatusLabelsPerLanguage(): void {
		$out = (new PortalBlockLayoutRows())->project(
			rows: [
				'statusField'  => 'status',
				'statusLabels' => ['awaiting_customer' => ' Wacht op je reactie ', 'new' => '', 'in progress' => 'Bezig', 'open' => str_repeat('x', 61)],
				'translations' => ['en' => ['statusLabels' => ['awaiting_customer' => 'Waiting for your reply', 'in_progress' => 3]]],
			]
		);

		$this->assertSame(expected: ['awaiting_customer' => 'Wacht op je reactie'], actual: $out['statusLabels']);
		$this->assertSame(
			expected: ['statusLabels' => ['awaiting_customer' => 'Waiting for your reply']],
			actual: $out['translations']['en']
		);
	}//end testKeepsStatusLabelsPerLanguage()

	/**
	 * A list keeps `numbered` only as true; anything else is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-26-list-row-numbers/specs/portal-contribution-contract/spec.md#requirement-a-list-may-number-its-rows
	 */
	public function testNumberedIsKeptOnlyAsTrue(): void {
		$rows = new PortalBlockLayoutRows();

		$this->assertSame(['statusField' => 'status', 'numbered' => true], $rows->project(['statusField' => 'status', 'numbered' => true]));
		$this->assertSame(['statusField' => 'status'], $rows->project(['statusField' => 'status', 'numbered' => 'yes']));
		$this->assertSame(['statusField' => 'status'], $rows->project(['statusField' => 'status', 'numbered' => false]));
	}//end testNumberedIsKeptOnlyAsTrue()

	/**
	 * `subtitleTemplateFields` keeps field names in order, each once, at most
	 * four; anything else is left out (board commonground/PtStart 'vraag van
	 * Team Communicatie').
	 *
	 * @return void
	 */
	public function testSubtitleTemplateFieldsKeepFieldNamesInOrder(): void {
		$rows = new PortalBlockLayoutRows();
		$this->assertSame(
			expected: ['subtitleTemplateFields' => ['reporterKind', 'status'], 'statusField' => 'status'],
			actual: $rows->project(rows: ['statusField' => 'status', 'subtitleTemplateFields' => [' reporterKind ', 'status', 'reporterKind', '1bad', 7]])
		);
		$this->assertSame(
			expected: ['a', 'b', 'c', 'd'],
			actual: $rows->project(rows: ['subtitleTemplateFields' => ['a', 'b', 'c', 'd', 'e']])['subtitleTemplateFields']
		);
		$this->assertSame(expected: [], actual: $rows->project(rows: ['subtitleTemplateFields' => ['x' => 'status']]));
		$this->assertSame(expected: [], actual: $rows->project(rows: ['subtitleTemplateFields' => 'status']));
		$this->assertSame(expected: [], actual: $rows->project(rows: ['subtitleTemplateFields' => ['1bad', ' ', 7]]));
	}//end testSubtitleTemplateFieldsKeepFieldNamesInOrder()
}//end class
