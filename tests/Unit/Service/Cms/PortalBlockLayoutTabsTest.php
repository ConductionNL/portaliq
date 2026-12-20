<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use PHPUnit\Framework\TestCase;

/**
 * Board conduction/PtTickets through the projector: a collection table's tabs and an
 * action block's form behind its button reach the site; anything else is left out.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutTabsTest extends TestCase {

	/**
	 * Tabs keep their field, ids, labels and values; a tab without an id or label, a twin id and a bad field are dropped.
	 *
	 * @return void
	 */
	public function testTabsKeepTheirShape(): void {
		$out = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'collection',
					'collection' => 'clientRequests',
					'tabs'       => [
						'field' => 'status',
						'items' => [
							[
								'id'        => 'open',
								'label'     => ' Open ',
								'labels'    => ['en' => 'Open', 'english' => 'x'],
								'in'        => ['new', 'open', '', ['x']],
								'sentence'  => ' {count} open. ',
								'sentences' => ['en' => '{count} open.', 'english' => 'x'],
							],
							['id' => 'all', 'label' => 'Alles', 'sentence' => ' ', 'sentences' => ['en' => 'All']],
							['id' => 'all', 'label' => 'Twice'],
							['label' => 'No id'],
							['id' => 'empty', 'label' => ''],
						],
					],
				],
				['type' => 'collection', 'collection' => 'x', 'tabs' => ['field' => 'bad field', 'items' => [['id' => 'a', 'label' => 'A']]]],
				['type' => 'action', 'collection' => '', 'behindButton' => true],
				['type' => 'action', 'collection' => '', 'behindButton' => 'yes'],
			]
		);

		$expected = [
			[
				'type'       => 'collection',
				'collection' => 'clientRequests',
				'tabs'       => [
					'field' => 'status',
					'items' => [
						[
							'id'        => 'open',
							'label'     => 'Open',
							'labels'    => ['en' => 'Open'],
							'in'        => ['new', 'open'],
							'sentence'  => '{count} open.',
							'sentences' => ['en' => '{count} open.'],
						],
						['id' => 'all', 'label' => 'Alles'],
					],
				],
			],
			['type' => 'action', 'collection' => '', 'behindButton' => true],
		];
		$this->assertSame(expected: $expected, actual: $out);
	}//end testTabsKeepTheirShape()

	/**
	 * Both client portals' ticket pages keep their tabs and their form behind 'Nieuw ticket'.
	 *
	 * @return void
	 */
	public function testTheClientPortalsKeepTheirTicketLayout(): void {
		// Board conduction/PtTickets draws four tabs, commonground/PtTickets three.
		$boards = [
			'mijn-conduction'   => ['Open', 'Wacht op jou', 'Opgelost', 'Alles'],
			'mijn-commonground' => ['Open', 'Wacht op jou', 'Gesloten'],
		];
		foreach ($boards as $site => $labels) {
			$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/'.$site.'.json';
			$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
			$out    = (new PortalBlockLayout())->project(layout: $layout);

			$tabs = array_values(array_filter($out, static fn (array $entry): bool => isset($entry['tabs']) === true));
			$this->assertCount(expectedCount: 1, haystack: $tabs, message: $site);
			$this->assertSame(
				expected: $labels,
				actual: array_column(array: $tabs[0]['tabs']['items'], column_key: 'label'),
				message: $site
			);
			$behind = array_filter($out, static fn (array $entry): bool => ($entry['behindButton'] ?? false) === true);
			$this->assertCount(expectedCount: 1, haystack: $behind, message: $site);
		}
	}//end testTheClientPortalsKeepTheirTicketLayout()

	/**
	 * A collection table keeps the columns it picks as field names, each once; anything else is left out.
	 *
	 * @return void
	 */
	public function testACollectionTableKeepsTheColumnsItPicks(): void {
		$out = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'collection', 'collection' => 'clientRequests', 'columns' => ['title', 'priority', 'title', 'bad name', 7, 'status']],
				['type' => 'collection', 'collection' => 'x', 'columns' => 'title'],
				['type' => 'action', 'collection' => '', 'columns' => ['title']],
			]
		);

		$this->assertSame(expected: ['title', 'priority', 'status'], actual: $out[0]['columns']);
		$this->assertArrayNotHasKey(key: 'columns', array: ($out[1] ?? []));
		$this->assertArrayNotHasKey(key: 'columns', array: ($out[2] ?? []));
	}//end testACollectionTableKeepsTheColumnsItPicks()
}//end class
