<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\BlockNoteFigures;
use PHPUnit\Framework\TestCase;

/**
 * A side column note's counts and its record filling keep only what is well formed.
 *
 * @spec openspec/changes/aside-note-counts/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
 * @spec openspec/changes/aside-note-within-share/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-share-of-its-rows-done-within-a-time
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
 */
class BlockNoteFiguresTest extends TestCase {

	public function testNoCountsOrAListOfCountsGivesNothing(): void {
		$figures = new BlockNoteFigures();

		$this->assertSame([], $figures->counting(note: []));
		$this->assertSame([], $figures->counting(note: ['counts' => 'open']));
		$this->assertSame([], $figures->counting(note: ['counts' => [['where' => []]]]));
	}//end testNoCountsOrAListOfCountsGivesNothing()

	public function testEveryCountPartIsKeptInItsShape(): void {
		$note = [
			'counts' => [
				'open'    => ['where' => ['field' => 'status', 'in' => ['new', 3, ['x']]]],
				'month'   => ['since' => ['field' => 'closedAt', 'period' => 'month']],
				'answer'  => ['average' => ['from' => 'createdAt', 'to' => 'answeredAt']],
				'score'   => ['mean' => ['field' => 'rating']],
				'onTime'  => ['within' => ['from' => 'createdAt', 'to' => 'answeredAt', 'minutes' => 240]],
				'all'     => [],
			],
		];

		$this->assertSame(
			[
				'counts' => [
					'open'   => ['where' => ['field' => 'status', 'in' => ['new', '3', '']]],
					'month'  => ['since' => ['field' => 'closedAt', 'period' => 'month']],
					'answer' => ['average' => ['from' => 'createdAt', 'to' => 'answeredAt']],
					'score'  => ['mean' => ['field' => 'rating']],
					'onTime' => ['within' => ['from' => 'createdAt', 'to' => 'answeredAt', 'minutes' => 240]],
					'all'    => [],
				],
			],
			(new BlockNoteFigures())->counting(note: $note)
		);
	}//end testEveryCountPartIsKeptInItsShape()

	public function testAMalformedPartDropsItsWholeCount(): void {
		$note = [
			'counts' => [
				'kept'        => ['mean' => ['field' => 'rating']],
				'emptyIn'     => ['where' => ['field' => 'status', 'in' => []]],
				'badField'    => ['where' => ['field' => 'sta tus', 'in' => ['new']]],
				'notMonth'    => ['since' => ['field' => 'closedAt', 'period' => 'week']],
				'noTo'        => ['average' => ['from' => 'createdAt']],
				'noMinutes'   => ['within' => ['from' => 'a', 'to' => 'b']],
				'zeroMinutes' => ['within' => ['from' => 'a', 'to' => 'b', 'minutes' => 0]],
				'meanNoField' => ['mean' => []],
			],
		];

		$this->assertSame(['counts' => ['kept' => ['mean' => ['field' => 'rating']]]], (new BlockNoteFigures())->counting(note: $note));
	}//end testAMalformedPartDropsItsWholeCount()

	public function testAtMostEightCountsAndTwelveValuesAreRead(): void {
		$counts = [];
		for ($i = 1; $i <= 10; $i++) {
			$counts['c'.$i] = ['where' => ['field' => 'status', 'in' => range(1, 15)]];
		}

		$out = (new BlockNoteFigures())->counting(note: ['counts' => $counts]);

		$this->assertSame(['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8'], array_keys($out['counts']));
		$this->assertCount(12, $out['counts']['c1']['where']['in']);
	}//end testAtMostEightCountsAndTwelveValuesAreRead()

	public function testOnlyCountsThatAreAllMalformedGiveNothing(): void {
		$this->assertSame([], (new BlockNoteFigures())->counting(note: ['counts' => ['x' => ['mean' => []], 'notArray' => 'open', '9starts' => ['mean' => ['field' => 'rating']]]]));
	}//end testOnlyCountsThatAreAllMalformedGiveNothing()

	public function testFillingNeedsFromRecord(): void {
		$figures = new BlockNoteFigures();

		$this->assertSame([], $figures->filling(note: []));
		$this->assertSame([], $figures->filling(note: ['fromRecord' => 'yes']));
		$this->assertSame(['fromRecord' => true], $figures->filling(note: ['fromRecord' => true, 'figureDisplay' => 'pie', 'term' => 'x']));
	}//end testFillingNeedsFromRecord()

	public function testFillingKeepsTheBarAndAWellFormedTerm(): void {
		$note = [
			'fromRecord'    => true,
			'figureDisplay' => 'bar',
			'term'          => [
				'from'       => ['registeredAt', 'bad field', 7, 'a', 'b', 'c', 'd'],
				'until'      => 'decidedBy',
				'endedField' => 'decidedAt',
			],
		];

		$this->assertSame(
			[
				'fromRecord'    => true,
				'figureDisplay' => 'bar',
				'term'          => ['from' => ['registeredAt', 'a', 'b', 'c'], 'until' => 'decidedBy', 'endedField' => 'decidedAt'],
			],
			(new BlockNoteFigures())->filling(note: $note)
		);
	}//end testFillingKeepsTheBarAndAWellFormedTerm()

	public function testATermWithoutAFieldToCountFromOrUntilIsLeftOut(): void {
		$figures = new BlockNoteFigures();

		$this->assertSame(['fromRecord' => true], $figures->filling(note: ['fromRecord' => true, 'term' => ['from' => ['bad field'], 'until' => 'x']]));
		$this->assertSame(['fromRecord' => true], $figures->filling(note: ['fromRecord' => true, 'term' => ['from' => 'start', 'until' => 'bad field']]));
		$this->assertSame(
			['fromRecord' => true, 'term' => ['from' => ['start'], 'until' => 'end']],
			$figures->filling(note: ['fromRecord' => true, 'term' => ['from' => 'start', 'until' => 'end', 'endedField' => 'bad field']])
		);
	}//end testATermWithoutAFieldToCountFromOrUntilIsLeftOut()
}//end class
