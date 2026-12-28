<?php

/**
 * Tests for the measures a figure carries beside its value.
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

use OCA\Portaliq\Service\Cms\PortalFigureAgainst;
use OCA\Portaliq\Service\Cms\PortalFigureCounts;
use OCA\Portaliq\Service\Cms\PortalFigureMeasures;
use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * PortalFigureMeasures: the `against` and `counts` measures of one figure, side by side.
 */
#[UsesClass(PortalFigureAgainst::class)]
#[UsesClass(PortalFigureCounts::class)]
#[UsesClass(PortalOverviewFigures::class)]
class PortalFigureMeasuresTest extends TestCase {

	/**
	 * Project one figure's measures.
	 *
	 * @param array<string, mixed> $figure The declared figure.
	 *
	 * @return array<string, mixed> The measures.
	 */
	private function project(array $figure): array {
		return (new PortalFigureMeasures())->project(figures: new PortalOverviewFigures(), figure: $figure);
	}//end project()

	/**
	 * A figure that declares both measures carries both.
	 *
	 * @return void
	 */
	public function testAFigureWithBothMeasuresCarriesBoth(): void {
		$measures = $this->project(
			figure: [
				'against' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'seats'],
				'counts'  => [['field' => 'status', 'values' => ['open'], 'as' => 'openCount']],
			]
		);

		$this->assertSame(expected: ['against', 'counts'], actual: array_keys($measures));
		$this->assertSame(expected: 'seats', actual: $measures['against']['field']);
		$this->assertSame(expected: 'openCount', actual: $measures['counts'][0]['as']);
	}//end testAFigureWithBothMeasuresCarriesBoth()

	/**
	 * A figure that declares one measure carries only that one.
	 *
	 * @return void
	 */
	public function testAFigureWithOneMeasureCarriesOnlyThat(): void {
		$onlyCounts = $this->project(figure: ['counts' => [['field' => 'status', 'values' => ['open'], 'as' => 'openCount']]]);

		$this->assertSame(expected: ['counts'], actual: array_keys($onlyCounts));
	}//end testAFigureWithOneMeasureCarriesOnlyThat()

	/**
	 * A figure that declares no measure carries none.
	 *
	 * @return void
	 */
	public function testAFigureWithoutMeasuresCarriesNone(): void {
		$this->assertSame(expected: [], actual: $this->project(figure: ['label' => 'Seats']));
	}//end testAFigureWithoutMeasuresCarriesNone()
}//end class
