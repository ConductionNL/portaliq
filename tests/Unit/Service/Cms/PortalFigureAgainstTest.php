<?php

/**
 * Unit tests for the second source a figure is measured against.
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
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalFigureAgainst;
use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\TestCase;

/**
 * A figure's `against` is kept to a fixed shape, and dropped without a field.
 */
class PortalFigureAgainstTest extends TestCase {

	/**
	 * Project one figure's `against`.
	 *
	 * @param array<string, mixed> $figure The declared figure.
	 *
	 * @return array<string, mixed> The measure.
	 */
	private function project(array $figure): array {
		return (new PortalFigureAgainst())->project(figures: new PortalOverviewFigures(), figure: $figure);
	}//end project()

	/**
	 * A source that names a field is kept as the figure's `against`.
	 *
	 * @return void
	 */
	public function testASourceWithAFieldIsKept(): void {
		$measure = $this->project(figure: ['against' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'seats']]);

		$this->assertSame(expected: ['against'], actual: array_keys($measure));
		$this->assertSame(expected: 'stackiq', actual: $measure['against']['app']);
		$this->assertSame(expected: 'seats', actual: $measure['against']['field']);
	}//end testASourceWithAFieldIsKept()

	/**
	 * With `shareAsValue` true the measure says the figure shows its share.
	 *
	 * @return void
	 */
	public function testTheShareAsValueIsKeptOnlyWhenTrue(): void {
		$against = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'seats'];

		$this->assertTrue(condition: $this->project(figure: ['against' => $against, 'shareAsValue' => true])['shareAsValue']);
		$this->assertArrayNotHasKey(key: 'shareAsValue', array: $this->project(figure: ['against' => $against, 'shareAsValue' => 'yes']));
		$this->assertArrayNotHasKey(key: 'shareAsValue', array: $this->project(figure: ['against' => $against]));
	}//end testTheShareAsValueIsKeptOnlyWhenTrue()

	/**
	 * Without a source that names a field there is no measure, even with `shareAsValue`.
	 *
	 * @return void
	 */
	public function testASourceWithoutAFieldGivesNoMeasure(): void {
		$this->assertSame(expected: [], actual: $this->project(figure: []));
		$this->assertSame(expected: [], actual: $this->project(figure: ['against' => 'seats']));
		$this->assertSame(
			expected: [],
			actual: $this->project(figure: ['against' => ['app' => 'stackiq', 'collection' => 'clientEnvironments'], 'shareAsValue' => true])
		);
		$this->assertSame(expected: [], actual: $this->project(figure: ['against' => ['field' => 'seats']]));
	}//end testASourceWithoutAFieldGivesNoMeasure()

	/**
	 * A figure that sets `shareAsValue` without an `against` source keeps
	 * neither: the option is left out of the stored overview.
	 *
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#scenario-the-option-needs-an-against-source
	 *
	 * @return void
	 */
	public function testShareAsValueWithoutAnAgainstSourceIsLeftOut(): void {
		$this->assertSame(expected: [], actual: $this->project(figure: ['shareAsValue' => true]));
		$this->assertSame(expected: [], actual: $this->project(figure: ['against' => null, 'shareAsValue' => true]));
		$this->assertArrayNotHasKey(key: 'shareAsValue', array: $this->project(figure: ['against' => 'seats', 'shareAsValue' => true]));
	}//end testShareAsValueWithoutAnAgainstSourceIsLeftOut()
}//end class
