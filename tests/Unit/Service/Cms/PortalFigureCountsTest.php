<?php

/**
 * Unit tests for a key figure's counts and note with counts.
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
 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalFigureCounts;
use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\TestCase;

/**
 * Tests the counts a figure's note may name.
 */
class PortalFigureCountsTest extends TestCase {

	/**
	 * A whole count and the note with counts are kept, per language.
	 *
	 * @return void
	 */
	public function testAFigureKeepsItsCountsAndNote(): void {
		$figures = (new PortalOverviewFigures())->project(figures: [
			[
				'label'        => 'Tickets',
				'note'         => 'open tickets',
				'noteCounted'  => 'open tickets, {waitingCount} wacht op jou',
				'noteCounteds' => ['en' => 'open tickets, {waitingCount} waiting on you'],
				'counts'       => [
					['field' => 'status', 'values' => ['awaiting_customer'], 'as' => 'waitingCount'],
				],
				'source'       => ['app' => 'pipelinq', 'collection' => 'clientRequests'],
			],
		]);

		$this->assertSame(expected: 'open tickets, {waitingCount} wacht op jou', actual: $figures[0]['noteCounted']);
		$this->assertSame(expected: ['en' => 'open tickets, {waitingCount} waiting on you'], actual: $figures[0]['noteCounteds']);
		$this->assertSame(
			expected: [['field' => 'status', 'values' => ['awaiting_customer'], 'as' => 'waitingCount']],
			actual: $figures[0]['counts']
		);
	}//end testAFigureKeepsItsCountsAndNote()

	/**
	 * A count without a field, a name or a value is left out; at most three are kept.
	 *
	 * @return void
	 */
	public function testACountThatIsNotWholeIsLeftOut(): void {
		$counts  = new PortalFigureCounts();
		$figures = new PortalOverviewFigures();
		$this->assertSame(expected: [], actual: $counts->project(figures: $figures, figure: []));
		$this->assertSame(expected: [], actual: $counts->project(figures: $figures, figure: ['counts' => ['a' => []]]));
		$this->assertSame(
			expected: [],
			actual: $counts->project(
				figures: $figures,
				figure: [
					'counts' => [
						['field' => 'status', 'as' => 'x'],
						['field' => 'status', 'values' => [''], 'as' => 'y'],
						['field' => 'a b', 'values' => ['v'], 'as' => 'z'],
					],
				]
			)
		);

		$many = array_fill(start_index: 0, count: 5, value: ['field' => 'status', 'values' => ['open'], 'as' => 'open']);
		$kept = $counts->project(figures: $figures, figure: ['counts' => $many]);
		$this->assertCount(expectedCount: PortalFigureCounts::MAX_COUNTS, haystack: $kept['counts']);
	}//end testACountThatIsNotWholeIsLeftOut()
}//end class
