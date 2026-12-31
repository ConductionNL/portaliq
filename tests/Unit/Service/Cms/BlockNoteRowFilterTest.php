<?php

/**
 * Tests for BlockNoteRowFilter: which row of its block a note is filled from.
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
 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\BlockNoteRowFilter;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
 */
class BlockNoteRowFilterTest extends TestCase {

	/**
	 * A well-formed filter on a note filled from the record is kept, its
	 * values as text and at most twelve.
	 *
	 * @return void
	 */
	public function testAWellFormedFilterIsKept(): void {
		$out = (new BlockNoteRowFilter())->project(
			note: ['fromRecord' => true, 'fromRow' => ['field' => 'status', 'in' => ['sent', 7, ['x'], ...range(1, 12)]]]
		);
		$this->assertSame(expected: 'status', actual: $out['fromRow']['field']);
		$this->assertSame(expected: ['sent', '7', '', '1', '2', '3', '4', '5', '6', '7', '8', '9'], actual: $out['fromRow']['in']);
	}//end testAWellFormedFilterIsKept()

	/**
	 * A filter is left out without `fromRecord`, without values, or with a
	 * field that is not a field name.
	 *
	 * @return void
	 */
	public function testAMalformedFilterIsLeftOut(): void {
		$filter = new BlockNoteRowFilter();
		$this->assertSame(expected: [], actual: $filter->project(note: ['fromRow' => ['field' => 'status', 'in' => ['sent']]]));
		$this->assertSame(expected: [], actual: $filter->project(note: ['fromRecord' => true, 'fromRow' => ['field' => 'status', 'in' => []]]));
		$this->assertSame(expected: [], actual: $filter->project(note: ['fromRecord' => true, 'fromRow' => ['field' => 'not a field', 'in' => ['sent']]]));
		$this->assertSame(expected: [], actual: $filter->project(note: ['fromRecord' => true, 'fromRow' => 'status']));
		$this->assertSame(expected: [], actual: $filter->project(note: ['fromRecord' => true]));
	}//end testAMalformedFilterIsLeftOut()

	/**
	 * A note filled from the record keeps its `whenRecord` beside `fromRow`,
	 * and a malformed one is left out on its own (credential-done-step).
	 *
	 * @return void
	 */
	public function testWhenRecordIsKeptBesideFromRow(): void {
		$filter = new BlockNoteRowFilter();
		$out    = $filter->project(
			note: [
				'fromRecord' => true,
				'whenRecord' => ['field' => 'status', 'in' => ['confirmed']],
				'fromRow'    => ['field' => 'status', 'in' => ['sent']],
			]
		);
		$this->assertSame(expected: ['field' => 'status', 'in' => ['confirmed']], actual: $out['whenRecord']);
		$this->assertSame(expected: ['field' => 'status', 'in' => ['sent']], actual: $out['fromRow']);

		$only = $filter->project(note: ['fromRecord' => true, 'whenRecord' => ['field' => 'status', 'in' => ['confirmed']]]);
		$this->assertSame(expected: ['whenRecord' => ['field' => 'status', 'in' => ['confirmed']]], actual: $only);

		$this->assertSame(expected: [], actual: $filter->project(note: ['whenRecord' => ['field' => 'status', 'in' => ['confirmed']]]));
		$this->assertSame(expected: [], actual: $filter->project(note: ['fromRecord' => true, 'whenRecord' => ['field' => 'status', 'in' => []]]));
	}//end testWhenRecordIsKeptBesideFromRow()

	/**
	 * A head button's `fromRow` is kept only when well formed.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/head-button-opens-a-row-action/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-row-action-on-the-first-row-that-matches
	 */
	public function testFromRowKeepsOnlyAWellFormedFilter(): void {
		$filter = new BlockNoteRowFilter();
		$this->assertSame(
			expected: ['fromRow' => ['field' => 'status', 'in' => ['sent']]],
			actual: $filter->fromRow(given: ['field' => 'status', 'in' => ['sent']])
		);
		$this->assertSame(expected: [], actual: $filter->fromRow(given: ['field' => 'status']));
		$this->assertSame(expected: [], actual: $filter->fromRow(given: 'status'));
	}//end testFromRowKeepsOnlyAWellFormedFilter()
}//end class
