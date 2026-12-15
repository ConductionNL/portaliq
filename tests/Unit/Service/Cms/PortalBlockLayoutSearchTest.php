<?php

/**
 * Tests for PortalBlockLayoutSearch: a collection table's search field.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutSearch;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutSearchTest extends TestCase {

	/**
	 * A search field keeps its words and well formed languages, and nothing else.
	 *
	 * @return void
	 */
	public function testASearchFieldKeepsItsWords(): void {
		$search = new PortalBlockLayoutSearch();

		$this->assertSame(
			expected: ['search' => ['label' => 'Zoek in tickets', 'labels' => ['en' => 'Search tickets']]],
			actual: $search->forEntry(
				entry: ['search' => ['label' => ' Zoek in tickets ', 'labels' => ['en' => 'Search tickets', 'english' => 'x', 'de' => ''], 'fields' => ['x']]],
			),
		);
		$this->assertSame(expected: [], actual: $search->forEntry(entry: ['search' => ['label' => '  ']]));
		$this->assertSame(expected: [], actual: $search->forEntry(entry: ['search' => true]));
		$this->assertSame(expected: [], actual: $search->forEntry(entry: []));
	}//end testASearchFieldKeepsItsWords()

	/**
	 * Only a collection table keeps a search field; both client portals' ticket lists have one.
	 *
	 * @return void
	 */
	public function testTheClientPortalsSearchTheirTicketList(): void {
		$out = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'action', 'collection' => '', 'behindButton' => true, 'search' => ['label' => 'Zoek']],
			],
		);
		$this->assertArrayNotHasKey(key: 'search', array: $out[0]);

		foreach (['mijn-conduction' => 'Zoek in tickets', 'mijn-commonground' => 'Zoek een ticket'] as $site => $label) {
			$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/'.$site.'.json';
			$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
			$found  = array_values(
				array_filter(
					(new PortalBlockLayout())->project(layout: $layout),
					static fn (array $entry): bool => isset($entry['search']) === true
				)
			);
			$this->assertCount(expectedCount: 1, haystack: $found, message: $site);
			$this->assertSame(expected: [$label, 'clientRequests'], actual: [$found[0]['search']['label'], $found[0]['collection']], message: $site);
		}
	}//end testTheClientPortalsSearchTheirTicketList()
}//end class
