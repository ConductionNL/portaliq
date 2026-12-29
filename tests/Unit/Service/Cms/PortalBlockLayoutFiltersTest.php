<?php

/**
 * Tests for PortalBlockLayoutFilters: a collection table's choice filters.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutFilters;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
 */
class PortalBlockLayoutFiltersTest extends TestCase {

	/**
	 * A filter keeps its field, its words and well formed languages; a field only once.
	 *
	 * @return void
	 */
	public function testAFilterKeepsItsFieldAndWords(): void {
		$filters = new PortalBlockLayoutFilters();

		$this->assertSame(
			expected: ['filters' => [
				['field' => 'category', 'label' => 'Alle apps', 'labels' => ['en' => 'All apps']],
				['field' => 'priority', 'label' => 'Prioriteit'],
			]],
			actual: $filters->forEntry(
				entry: ['filters' => [
					['field' => ' category ', 'label' => 'Alle apps', 'labels' => ['en' => 'All apps', 'english' => 'x'], 'values' => ['x']],
					['field' => 'category', 'label' => 'Twice'],
					['field' => 'priority', 'label' => 'Prioriteit'],
					['field' => 'bad field', 'label' => 'X'],
					['field' => 'status', 'label' => ' '],
					'status',
				]],
			),
		);
	}//end testAFilterKeepsItsFieldAndWords()

	/**
	 * Nothing usable, nothing kept; at most five filters.
	 *
	 * @return void
	 */
	public function testNothingUsableIsLeftOutAndFiveAtMost(): void {
		$filters = new PortalBlockLayoutFilters();

		$this->assertSame(expected: [], actual: $filters->forEntry(entry: []));
		$this->assertSame(expected: [], actual: $filters->forEntry(entry: ['filters' => true]));
		$this->assertSame(expected: [], actual: $filters->forEntry(entry: ['filters' => ['a' => ['field' => 'x', 'label' => 'X']]]));
		$this->assertSame(expected: [], actual: $filters->forEntry(entry: ['filters' => [['label' => 'X']]]));

		$many = [];
		foreach (['a', 'b', 'c', 'd', 'e', 'f', 'g'] as $field) {
			$many[] = ['field' => $field, 'label' => strtoupper($field)];
		}

		$this->assertCount(expectedCount: 5, haystack: $filters->forEntry(entry: ['filters' => $many])['filters']);
	}//end testNothingUsableIsLeftOutAndFiveAtMost()

	/**
	 * Only a collection table keeps filters; Mijn Conduction's ticket list has two.
	 *
	 * @return void
	 */
	public function testMijnConductionFiltersItsTicketList(): void {
		$out = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'action', 'collection' => '', 'behindButton' => true, 'filters' => [['field' => 'x', 'label' => 'X']]],
			],
		);
		$this->assertArrayNotHasKey(key: 'filters', array: $out[0]);

		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-conduction.json';
		$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
		$found  = array_values(
			array_filter(
				(new PortalBlockLayout())->project(layout: $layout),
				static fn (array $entry): bool => isset($entry['filters']) === true
			)
		);
		$this->assertCount(expectedCount: 1, haystack: $found);
		$this->assertSame(expected: 'clientRequests', actual: $found[0]['collection']);
		$this->assertSame(expected: ['category', 'priority', 'reporterName'], actual: array_column($found[0]['filters'], 'field'));
	}//end testMijnConductionFiltersItsTicketList()

	/**
	 * A filter marked `mine: true` stays a chip; any other value of `mine` is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-choice-filter-may-be-a-chip-for-the-signed-in-persons-own-rows
	 */
	public function testAMineFilterStaysAChip(): void {
		$out = (new PortalBlockLayoutFilters())->forEntry(
			entry: ['filters' => [
				['field' => 'reporterName', 'label' => 'Gemeld door mij', 'labels' => ['en' => 'Reported by me'], 'mine' => true],
				['field' => 'priority', 'label' => 'Prioriteit', 'mine' => 'yes'],
			]],
		);

		$this->assertSame(
			expected: ['filters' => [
				['field' => 'reporterName', 'label' => 'Gemeld door mij', 'mine' => true, 'labels' => ['en' => 'Reported by me']],
				['field' => 'priority', 'label' => 'Prioriteit'],
			]],
			actual: $out,
		);
	}//end testAMineFilterStaysAChip()

	/**
	 * A `mine` chip may start pressed; `pressed` on a plain filter is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-tickets-list-set-tokens/specs/portal-contribution-contract/spec.md#requirement-a-mine-chip-may-start-pressed
	 */
	public function testAMineChipMayStartPressed(): void {
		$out = (new PortalBlockLayoutFilters())->forEntry(
			entry: ['filters' => [
				['field' => 'reporterName', 'label' => 'Gemeld door mij', 'mine' => true, 'pressed' => true],
				['field' => 'priority', 'label' => 'Prioriteit', 'pressed' => true],
			]],
		);

		$this->assertSame(
			expected: ['filters' => [
				['field' => 'reporterName', 'label' => 'Gemeld door mij', 'mine' => true, 'pressed' => true],
				['field' => 'priority', 'label' => 'Prioriteit'],
			]],
			actual: $out,
		);
	}//end testAMineChipMayStartPressed()
}//end class
