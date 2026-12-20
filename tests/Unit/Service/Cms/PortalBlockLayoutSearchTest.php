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

	/**
	 * A search field keeps a placeholder worded apart from its label, as the client portals' boards draw the hint inside the field.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function testASearchFieldKeepsItsOwnPlaceholder(): void {
		$out = (new PortalBlockLayoutSearch())->forEntry(
			entry: ['search' => ['label' => 'Zoek een ticket', 'placeholder' => 'Zoek op nummer of onderwerp', 'placeholders' => ['en' => 'Search by number or subject']]]
		);
		$this->assertSame(
			expected: ['search' => ['label' => 'Zoek een ticket', 'placeholder' => 'Zoek op nummer of onderwerp', 'placeholders' => ['en' => 'Search by number or subject']]],
			actual: $out
		);
		$this->assertSame(
			expected: ['search' => ['label' => 'Zoek']],
			actual: (new PortalBlockLayoutSearch())->forEntry(entry: ['search' => ['label' => 'Zoek', 'placeholder' => '  ']]),
			message: 'an empty placeholder is left out'
		);

		$boards = ['mijn-conduction' => 'Zoek op nummer, onderwerp of app', 'mijn-commonground' => 'Zoek op nummer of onderwerp'];
		foreach ($boards as $site => $placeholder) {
			$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/'.$site.'.json';
			$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
			$found  = array_values(
				array_filter(
					(new PortalBlockLayout())->project(layout: $layout),
					static fn (array $entry): bool => isset($entry['search']) === true
				)
			);
			$this->assertSame(expected: $placeholder, actual: $found[0]['search']['placeholder'], message: $site);
		}
	}//end testASearchFieldKeepsItsOwnPlaceholder()

	/**
	 * An export button keeps its words like a search field, on a collection table only; the client portal's ticket list has one.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
	 */
	public function testAnExportButtonKeepsItsWordsOnACollectionTable(): void {
		$search = new PortalBlockLayoutSearch();
		$this->assertSame(
			expected: ['export' => ['label' => 'Exporteren', 'labels' => ['en' => 'Export']]],
			actual: $search->forEntry(entry: ['export' => ['label' => ' Exporteren ', 'labels' => ['en' => 'Export']]], key: 'export'),
		);
		$this->assertSame(expected: [], actual: $search->forEntry(entry: ['export' => ['label' => '']], key: 'export'));
		$this->assertSame(expected: [], actual: $search->forEntry(entry: ['search' => ['label' => 'Zoek']], key: 'export'));

		$out = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'collection', 'collection' => 'clientRequests', 'export' => ['label' => 'Exporteren']],
				['type' => 'action', 'collection' => '', 'behindButton' => true, 'export' => ['label' => 'Exporteren']],
			],
		);
		$this->assertSame(expected: ['label' => 'Exporteren'], actual: $out[0]['export']);
		$this->assertArrayNotHasKey(key: 'export', array: $out[1]);

		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-conduction.json';
		$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
		$found  = array_values(
			array_filter(
				(new PortalBlockLayout())->project(layout: $layout),
				static fn (array $entry): bool => isset($entry['export']) === true
			)
		);
		$this->assertSame(expected: [['label' => 'Exporteren', 'labels' => ['en' => 'Export']]], actual: array_column($found, 'export'));
	}//end testAnExportButtonKeepsItsWordsOnACollectionTable()
}//end class
