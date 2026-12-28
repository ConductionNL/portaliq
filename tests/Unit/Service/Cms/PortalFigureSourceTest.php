<?php

/**
 * Tests for how an overview figure's data source is cleaned.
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

use OCA\Portaliq\Service\Cms\PortalFigureSource;
use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\TestCase;

/**
 * PortalFigureSource: which parts of a figure's source a portal keeps.
 */
class PortalFigureSourceTest extends TestCase {

	/**
	 * The source under test.
	 *
	 * @return PortalFigureSource The source.
	 */
	private function source(): PortalFigureSource {
		return new PortalFigureSource(figures: new PortalOverviewFigures());
	}//end source()

	/**
	 * A source that is not an array, or has no app and collection, is dropped.
	 *
	 * @return void
	 */
	public function testASourceWithoutATargetIsDropped(): void {
		$source = $this->source();

		$this->assertNull(actual: $source->project(source: 'cases'));
		$this->assertNull(actual: $source->project(source: []));
		$this->assertNull(actual: $source->project(source: ['app' => 'zaken']));
		$this->assertNull(actual: $source->project(source: ['app' => 'zaken', 'collection' => 'not valid!']));
	}//end testASourceWithoutATargetIsDropped()

	/**
	 * A target alone comes back without field, aggregate or filter.
	 *
	 * @return void
	 */
	public function testATargetAloneIsKept(): void {
		$out = $this->source()->project(source: ['app' => 'zaken', 'collection' => 'cases']);

		$this->assertSame(expected: ['app' => 'zaken', 'collection' => 'cases'], actual: $out);
	}//end testATargetAloneIsKept()

	/**
	 * A mean keeps its decimals (limited to 0 to 3) and its affixes (cut to 8).
	 *
	 * @return void
	 */
	public function testAMeanKeepsClampedDecimalsAndCutAffixes(): void {
		$out = $this->source()->project(source: [
			'app'        => 'zaken',
			'collection' => 'cases',
			'field'      => 'days',
			'aggregate'  => 'mean',
			'decimals'   => 9,
			'prefix'     => '~',
			'suffix'     => ' calendar days',
		]);

		$this->assertSame(expected: 'days', actual: $out['field']);
		$this->assertSame(expected: 'mean', actual: $out['aggregate']);
		$this->assertSame(expected: 3, actual: $out['decimals']);
		$this->assertSame(expected: '~', actual: $out['prefix']);
		$this->assertSame(expected: ' calenda', actual: $out['suffix']);

		$low = $this->source()->project(source: [
			'app' => 'zaken', 'collection' => 'cases', 'field' => 'days', 'aggregate' => 'sum', 'decimals' => -2,
		]);
		$this->assertSame(expected: 0, actual: $low['decimals']);
	}//end testAMeanKeepsClampedDecimalsAndCutAffixes()

	/**
	 * The soonest aggregate carries no decimals and no affixes.
	 *
	 * @return void
	 */
	public function testSoonestCarriesNoDecimalsOrAffixes(): void {
		$out = $this->source()->project(source: [
			'app' => 'agenda', 'collection' => 'events', 'field' => 'start', 'aggregate' => 'soonest',
			'decimals' => 2, 'prefix' => 'x', 'suffix' => 'y',
		]);

		$this->assertSame(expected: 'soonest', actual: $out['aggregate']);
		$this->assertArrayNotHasKey(key: 'decimals', array: $out);
		$this->assertArrayNotHasKey(key: 'prefix', array: $out);
		$this->assertArrayNotHasKey(key: 'suffix', array: $out);
	}//end testSoonestCarriesNoDecimalsOrAffixes()

	/**
	 * An unknown aggregate is dropped and only the known format is kept.
	 *
	 * @return void
	 */
	public function testUnknownAggregateAndFormatAreDropped(): void {
		$bad = $this->source()->project(source: [
			'app' => 'dms', 'collection' => 'files', 'field' => 'size', 'aggregate' => 'median', 'format' => 'euro',
		]);
		$this->assertSame(expected: ['app' => 'dms', 'collection' => 'files', 'field' => 'size'], actual: $bad);

		$good = $this->source()->project(source: [
			'app' => 'dms', 'collection' => 'files', 'field' => 'size', 'aggregate' => 'sum', 'format' => 'bytes',
		]);
		$this->assertSame(expected: 'bytes', actual: $good['format']);
	}//end testUnknownAggregateAndFormatAreDropped()

	/**
	 * The filter keeps non-empty texts, at most twenty, and needs a field.
	 *
	 * @return void
	 */
	public function testTheFilterKeepsTextsUpToTwentyAndNeedsAField(): void {
		$values = array_merge(['open', '', '  '], array_map(static fn (int $i): string => 'v'.$i, range(1, 30)));
		$out    = $this->source()->project(source: [
			'app' => 'zaken', 'collection' => 'cases', 'where' => ['field' => 'status', 'in' => $values],
		]);

		$this->assertSame(expected: 'status', actual: $out['where']['field']);
		$this->assertCount(expectedCount: 20, haystack: $out['where']['in']);
		$this->assertSame(expected: 'open', actual: $out['where']['in'][0]);
		$this->assertSame(expected: 'v1', actual: $out['where']['in'][1]);

		$noField = $this->source()->project(source: [
			'app' => 'zaken', 'collection' => 'cases', 'where' => ['field' => '', 'in' => ['open']],
		]);
		$this->assertArrayNotHasKey(key: 'where', array: $noField);

		$noValues = $this->source()->project(source: [
			'app' => 'zaken', 'collection' => 'cases', 'where' => ['field' => 'status', 'in' => ['', ' ']],
		]);
		$this->assertArrayNotHasKey(key: 'where', array: $noValues);
	}//end testTheFilterKeepsTextsUpToTwentyAndNeedsAField()
}//end class
