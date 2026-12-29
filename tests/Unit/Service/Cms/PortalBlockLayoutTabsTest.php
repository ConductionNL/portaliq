<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutTabs;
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
	 * A tab keeps `tone: warning` for its count (board commonground/PtTickets:
	 * the yellow count of "Wacht op jou"); any other tone is left out.
	 *
	 * @return void
	 */
	public function testATabKeepsAWarningToneForItsCount(): void {
		$out = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'collection',
					'collection' => 'clientRequests',
					'tabs'       => [
						'field' => 'status',
						'items' => [
							['id' => 'waiting', 'label' => 'Wacht op jou', 'tone' => 'warning'],
							['id' => 'open', 'label' => 'Open', 'tone' => 'loud'],
						],
					],
				],
			]
		);

		$items = $out[0]['tabs']['items'];
		$this->assertSame(expected: 'warning', actual: $items[0]['tone']);
		$this->assertArrayNotHasKey(key: 'tone', array: $items[1]);
	}//end testATabKeepsAWarningToneForItsCount()

	/**
	 * A tab keeps its own field when it names a plain one (board
	 * commonground/PtTickets: "Storingen en onderhoud" reads the request
	 * type); a bad or empty field is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/tab-own-field/specs/portal-contribution-contract/spec.md#requirement-a-tab-may-read-its-own-field
	 */
	public function testATabKeepsItsOwnField(): void {
		$out = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'collection',
					'collection' => 'clientRequests',
					'tabs'       => [
						'field' => 'status',
						'items' => [
							['id' => 'open', 'label' => 'Open', 'in' => ['open']],
							['id' => 'outages', 'label' => 'Storingen', 'field' => 'requestType', 'in' => ['storing']],
							['id' => 'bad', 'label' => 'Bad', 'field' => 'agreement.state'],
							['id' => 'empty', 'label' => 'Empty', 'field' => ''],
						],
					],
				],
			]
		);

		$items = $out[0]['tabs']['items'];
		$this->assertSame(expected: 'status', actual: $out[0]['tabs']['field']);
		$this->assertArrayNotHasKey(key: 'field', array: $items[0]);
		$this->assertSame(expected: 'requestType', actual: $items[1]['field']);
		$this->assertArrayNotHasKey(key: 'field', array: $items[2]);
		$this->assertArrayNotHasKey(key: 'field', array: $items[3]);
	}//end testATabKeepsItsOwnField()

	/**
	 * Both client portals' ticket pages keep their tabs and their form behind 'Nieuw ticket'.
	 *
	 * @return void
	 */
	public function testTheClientPortalsKeepTheirTicketLayout(): void {
		// Board conduction/PtTickets draws four tabs, commonground/PtTickets four too.
		$boards = [
			'mijn-conduction'   => ['Open', 'Wacht op jou', 'Opgelost', 'Alles'],
			'mijn-commonground' => ['Open', 'Wacht op jou', 'Gesloten', 'Storingen en onderhoud'],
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
			$behind = array_filter(
				$out,
				static fn (array $entry): bool => ($entry['behindButton'] ?? false) === true && ($entry['app'] ?? '') === 'pipelinq'
			);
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

	public function testTabsAreCappedAtSixAndDuplicateIdsAreDropped(): void {
		$items = [['id' => 'a', 'label' => 'first'], ['id' => 'a', 'label' => 'second']];
		foreach (range(1, 10) as $number) {
			$items[] = ['id' => 't' . $number, 'label' => 'T' . $number];
		}

		$out = (new \OCA\Portaliq\Service\Cms\PortalBlockLayoutTabs())->forEntry(['tabs' => ['field' => 'status', 'items' => $items]]);

		$this->assertCount(6, $out['tabs']['items']);
		$this->assertSame(['a', 't1', 't2', 't3', 't4', 't5'], array_column($out['tabs']['items'], 'id'));
		$this->assertSame('first', $out['tabs']['items'][0]['label']);
	}//end testTabsAreCappedAtSixAndDuplicateIdsAreDropped()

	public function testNoUsableTabYieldsNoTabs(): void {
		$tabs = new \OCA\Portaliq\Service\Cms\PortalBlockLayoutTabs();

		$this->assertSame([], $tabs->forEntry(['tabs' => ['field' => 'status', 'items' => ['x', 5, ['id' => '1bad', 'label' => 'A'], ['id' => 'ok', 'label' => ' ']]]]));
		$this->assertSame([], $tabs->forEntry(['tabs' => ['field' => 'status', 'items' => []]]));
	}//end testNoUsableTabYieldsNoTabs()

	/**
	 * The tabs keep the closing words of their counted line, a summary's field included; an unusable `clear` is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-the-counted-line-may-close-with-whether-every-counted-row-is-in-time
	 */
	public function testTheTabsKeepTheClosingWordsOfTheirLine(): void {
		$tabs  = new \OCA\Portaliq\Service\Cms\PortalBlockLayoutTabs();
		$items = [['id' => 'open', 'label' => 'Open', 'in' => ['open']]];
		$clear = [
			'field'      => 'agreement.state',
			'in'         => ['breached', ''],
			'sentence'   => 'Alles binnen de afgesproken tijd.',
			'sentences'  => ['en' => 'All within the agreed time.'],
			'otherwise'  => '{count} over de afgesproken tijd.',
			'otherwises' => ['en' => '{count} past the agreed time.'],
		];

		$out = $tabs->forEntry(entry: ['tabs' => ['field' => 'status', 'items' => $items, 'clear' => $clear]]);
		$this->assertSame(
			expected: [
				'field'      => 'agreement.state',
				'in'         => ['breached'],
				'sentence'   => 'Alles binnen de afgesproken tijd.',
				'sentences'  => ['en' => 'All within the agreed time.'],
				'otherwises' => ['en' => '{count} past the agreed time.'],
				'otherwise'  => '{count} over de afgesproken tijd.',
			],
			actual: $out['tabs']['clear'],
		);

		$bads = [
			['field' => 'a.b.c', 'in' => ['x'], 'sentence' => 'S'],
			['field' => 'state', 'in' => [], 'sentence' => 'S'],
			['field' => 'state', 'in' => ['x']],
			'clear',
		];
		foreach ($bads as $bad) {
			$kept = $tabs->forEntry(entry: ['tabs' => ['field' => 'status', 'items' => $items, 'clear' => $bad]]);
			$this->assertArrayNotHasKey(key: 'clear', array: $kept['tabs']);
		}
	}//end testTheTabsKeepTheClosingWordsOfTheirLine()

	/**
	 * A collection table keeps its paging: a whole size from two to a hundred and its line per language.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
	 */
	public function testACollectionTableKeepsItsPaging(): void {
		$out = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'collection',
					'collection' => 'a',
					'paging'     => [
						'size'  => 7,
						'line'  => '{from} tot {to} van {total} tickets',
						'lines' => ['en' => '{from} to {to} of {total} tickets', 'xx-long' => 'x'],
						'other' => 1,
					],
				],
				['type' => 'collection', 'collection' => 'b', 'paging' => ['size' => 1]],
				['type' => 'collection', 'collection' => 'c', 'paging' => ['size' => '7']],
				['type' => 'collection', 'collection' => 'd', 'paging' => ['size' => 101]],
			]
		);

		$this->assertSame(
			expected: ['size' => 7, 'line' => '{from} tot {to} van {total} tickets', 'lines' => ['en' => '{from} to {to} of {total} tickets']],
			actual: $out[0]['paging'],
		);
		foreach ([1, 2, 3] as $index) {
			$this->assertArrayNotHasKey(key: 'paging', array: ($out[$index] ?? []));
		}
	}//end testACollectionTableKeepsItsPaging()

	/**
	 * At most six tabs are kept, the first six in order.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 *
	 * @return void
	 */
	public function testAtMostSixTabsAreKept(): void {
		$items = [];
		foreach (range(start: 1, end: 8) as $n) {
			$items[] = ['id' => "tab$n", 'label' => "Tab $n"];
		}

		$out = (new PortalBlockLayoutTabs())->forEntry(entry: ['tabs' => ['field' => 'status', 'items' => $items]]);

		$this->assertSame(
			expected: ['tab1', 'tab2', 'tab3', 'tab4', 'tab5', 'tab6'],
			actual: array_column($out['tabs']['items'], 'id')
		);
	}//end testAtMostSixTabsAreKept()
}//end class
