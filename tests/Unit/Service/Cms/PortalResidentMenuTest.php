<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalResidentMenu;
use PHPUnit\Framework\TestCase;

/**
 * The resident menu's public projection: plain text, item names only, and
 * the declared limits.
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
class PortalResidentMenuTest extends TestCase {

	/**
	 * A card label that is not text, a group without a title and an item
	 * that is not a name are left out; an empty menu projects nothing.
	 *
	 * @return void
	 */
	public function testWhatIsNotTextOrANameIsLeftOut(): void {
		$menu = new PortalResidentMenu();

		$this->assertSame([], $menu->project(portal: []));
		$this->assertSame(
			['groups' => [['title' => 'Zaken', 'items' => ['cases']]]],
			$menu->project(portal: ['residentMenu' => [
				'cardLabel' => ['not' => 'text'],
				'groups'    => [
					['title' => ['x'], 'items' => ['tasks']],
					'not a group',
					['title' => ' Zaken ', 'items' => ['cases', 'with space', 7]],
				],
			]])
		);
	}//end testWhatIsNotTextOrANameIsLeftOut()

	/**
	 * At most 12 groups of 20 items, and at most 60 left-out items, each once.
	 *
	 * @return void
	 */
	public function testTheLimitsHold(): void {
		$items   = array_map(static fn (int $n): string => 'item-'.$n, range(1, 65));
		$groups  = array_fill(0, 15, ['title' => 'Groep', 'items' => $items]);
		$leave   = array_merge(['tasks', 'tasks'], $items);
		$project = (new PortalResidentMenu())->project(portal: ['residentMenu' => ['groups' => $groups, 'leaveOut' => $leave]]);

		$this->assertCount(12, $project['groups']);
		$this->assertCount(20, $project['groups'][0]['items']);
		$this->assertSame(array_merge(['tasks'], array_slice($items, 0, 58)), $project['leaveOut']);
	}//end testTheLimitsHold()

	/**
	 * A group may hold a plain link to an in-site route, with its name per
	 * language; a link to another site or without a name is left out.
	 *
	 * @return void
	 */
	public function testAGroupMayHoldAPlainLink(): void {
		$project = (new PortalResidentMenu())->project(portal: ['residentMenu' => ['groups' => [
			['title' => 'Wijziging doorgeven', 'items' => [
				['name' => ' Wijziging doorgeven ', 'names' => ['en' => 'Report a change', 'bad tag' => 'x'], 'link' => '/verhuizing-doorgeven'],
				['name' => 'Elders', 'link' => 'https://example.com/'],
				['name' => 'Protocol relatief', 'link' => '//example.com/'],
				['name' => '', 'link' => '/leeg'],
				['link' => '/zonder-naam'],
			]],
		]]]);

		$this->assertSame(
			['groups' => [['title' => 'Wijziging doorgeven', 'items' => [
				['name' => 'Wijziging doorgeven', 'link' => '/verhuizing-doorgeven', 'names' => ['en' => 'Report a change']],
			]]]],
			$project
		);
	}//end testAGroupMayHoldAPlainLink()

	/**
	 * A group may place a named item under a menu name of its own, with that
	 * name per language; an item that is not a name is left out, and a plain
	 * link stays a link.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
	 */
	public function testAGroupMayRenameAPlacedItemInTheMenu(): void {
		$project = (new PortalResidentMenu())->project(portal: ['residentMenu' => ['groups' => [
			['title' => 'Tickets', 'items' => [
				['item' => ' pipelinq:organisationRequests ', 'name' => ' Mijn tickets ', 'names' => ['en' => 'My tickets', 'bad tag' => 'x']],
				['item' => 'inbox'],
				['item' => ''],
				['item' => 'not a name!'],
				['item' => 3],
				['name' => 'Ticket aanmaken', 'link' => '/ticket-aanmaken'],
			]],
		]]]);

		$this->assertSame(
			expected: ['groups' => [['title' => 'Tickets', 'items' => [
				['item' => 'pipelinq:organisationRequests', 'name' => 'Mijn tickets', 'names' => ['en' => 'My tickets']],
				['item' => 'inbox'],
				['name' => 'Ticket aanmaken', 'link' => '/ticket-aanmaken'],
			]]]],
			actual: $project
		);
	}//end testAGroupMayRenameAPlacedItemInTheMenu()

	/**
	 * A group names itself in the site's other languages by language tag;
	 * an untagged key or an empty title is left out, and a group without
	 * any keeps no `titles`.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-group-title-may-name-itself-in-each-language-of-the-site
	 */
	public function testAGroupTitleNamesItselfPerLanguage(): void {
		$project = (new PortalResidentMenu())->project(portal: ['residentMenu' => [
			'groups' => [
				[
					'title'  => 'Lopende zaken',
					'titles' => ['en' => ' Ongoing cases ', 'en-GB' => 'Cases', 'english' => 'x', 'de' => '', 0 => 'y'],
					'items'  => ['cases'],
				],
				['title' => 'Berichtenbox', 'titles' => 'Inbox', 'items' => ['inbox']],
			],
		]]);

		$this->assertSame(
			expected: [
				['title' => 'Lopende zaken', 'items' => ['cases'], 'titles' => ['en' => 'Ongoing cases', 'en-GB' => 'Cases']],
				['title' => 'Berichtenbox', 'items' => ['inbox']],
			],
			actual: $project['groups']
		);
	}//end testAGroupTitleNamesItselfPerLanguage()
	/**
	 * A theme's item is named by its navigation key `__theme__:<slug>`, so a
	 * portal can lay out "Thema’s" as its own group (board MyMenu) and leave
	 * a theme out; any other leading underscore is still not a name.
	 *
	 * @return void
	 */
	public function testAThemeIsNamedByItsNavigationKey(): void {
		$project = (new PortalResidentMenu())->project(portal: ['residentMenu' => [
			'groups'   => [['title' => 'Thema’s', 'items' => ['__theme__:parkeren', '__tasks__', '_x', '__theme__:']]],
			'leaveOut' => ['__theme__:afval', '__inbox__'],
		]]);

		$this->assertSame(expected: [['title' => 'Thema’s', 'items' => ['__theme__:parkeren']]], actual: $project['groups']);
		$this->assertSame(expected: ['__theme__:afval'], actual: $project['leaveOut']);
	}//end testAThemeIsNamedByItsNavigationKey()

	/**
	 * `inHeader` reaches the site only as `true`; anything else is left out.
	 *
	 * @return void
	 */
	public function testTheMenuInTheHeaderBarIsProjectedOnlyWhenTrue(): void {
		$menu = new PortalResidentMenu();

		$this->assertSame(expected: ['inHeader' => true], actual: $menu->project(portal: ['residentMenu' => ['inHeader' => true]]));
		$this->assertSame(expected: [], actual: $menu->project(portal: ['residentMenu' => ['inHeader' => false]]));
		$this->assertSame(expected: [], actual: $menu->project(portal: ['residentMenu' => ['inHeader' => 'yes']]));
		// The declared groups as the whole menu, only as `true` (env-portal-match-1220).
		$this->assertSame(expected: ['onlyDeclared' => true], actual: $menu->project(portal: ['residentMenu' => ['onlyDeclared' => true]]));
		$this->assertSame(expected: [], actual: $menu->project(portal: ['residentMenu' => ['onlyDeclared' => 1]]));
	}//end testTheMenuInTheHeaderBarIsProjectedOnlyWhenTrue()

	/**
	 * `actingForInHeader` reaches the site only as `true`; anything else is left out.
	 *
	 * @return void
	 */
	public function testTheActingForChooserInTheHeaderIsProjectedOnlyWhenTrue(): void {
		$menu = new PortalResidentMenu();

		$both = ['inHeader' => true, 'actingForInHeader' => true];
		$this->assertSame(expected: $both, actual: $menu->project(portal: ['residentMenu' => $both]));
		$this->assertSame(expected: [], actual: $menu->project(portal: ['residentMenu' => ['actingForInHeader' => false]]));
		$this->assertSame(expected: [], actual: $menu->project(portal: ['residentMenu' => ['actingForInHeader' => 'yes']]));
	}//end testTheActingForChooserInTheHeaderIsProjectedOnlyWhenTrue()

	/**
	 * The card label per language (greeting-line-in-the-page-language): language tags only.
	 *
	 * @return void
	 */
	public function testTheCardLabelMayNameItselfPerLanguage(): void {
		$menu = new PortalResidentMenu();

		$this->assertSame(
			['cardLabel' => 'Je bent ingelogd voor', 'cardLabels' => ['en' => 'You are logged in for']],
			$menu->project(portal: ['residentMenu' => [
				'cardLabel'  => 'Je bent ingelogd voor',
				'cardLabels' => ['en' => ' You are logged in for ', 'x y' => 'z', 'de' => ''],
			]])
		);
	}//end testTheCardLabelMayNameItselfPerLanguage()
	/**
	 * A portal's own names of contributed pages keep only `app:page` names
	 * with a usable name per language code.
	 *
	 * @return void
	 */
	public function testAPortalNamesAContributedPageItsOwnWay(): void {
		$project = (new PortalResidentMenu())->project(
			portal: [
				'residentMenu' => [
					'labels' => [
						'shillinq:salesInvoices' => ['nl' => ' Facturen ', 'en' => 'Invoices', 'english' => 'Bad', 'de' => ''],
						'inbox'                  => ['nl' => 'Post'],
						'bad name!'              => ['nl' => 'Iets'],
						'planninq:clientProjects' => 'Mijn klus',
					],
				],
			]
		);
		$this->assertSame(
			expected: ['shillinq:salesInvoices' => ['nl' => 'Facturen', 'en' => 'Invoices']],
			actual: $project['labels']
		);
		$this->assertArrayNotHasKey(key: 'labels', array: (new PortalResidentMenu())->project(portal: ['residentMenu' => ['labels' => 'x']]));
	}//end testAPortalNamesAContributedPageItsOwnWay()

	/**
	 * A portal's descriptions of dropdown items keep only item names and
	 * in-site routes with a usable text per language code (board conduction/PtChrome).
	 *
	 * @return void
	 */
	public function testAPortalDescribesADropdownItem(): void {
		$project = (new PortalResidentMenu())->project(
			portal: [
				'residentMenu' => [
					'descriptions' => [
						'pipelinq:organisationRequests' => ['nl' => ' Je meldingen ', 'en' => 'Your reports', 'english' => 'Bad'],
						'/aanvragen'                    => ['nl' => 'Een app aanvragen'],
						'//evil.example'                => ['nl' => 'Weg'],
						'bad name!'                     => ['nl' => 'Iets'],
						'inbox'                         => 'Post',
						0                               => ['nl' => 'Geen naam'],
						'cases'                         => ['nl' => ['Lijst'], 'en' => 'Cases', 7 => 'Zeven'],
					],
				],
			]
		);
		$this->assertSame(
			expected: [
				'pipelinq:organisationRequests' => ['nl' => 'Je meldingen', 'en' => 'Your reports'],
				'/aanvragen'                    => ['nl' => 'Een app aanvragen'],
				'cases'                         => ['en' => 'Cases'],
			],
			actual: $project['descriptions']
		);
		$this->assertArrayNotHasKey(key: 'descriptions', array: (new PortalResidentMenu())->project(portal: ['residentMenu' => ['descriptions' => 'x']]));
	}//end testAPortalDescribesADropdownItem()

	/**
	 * A portal's dropdown summaries keep only `app:page` names with a text per
	 * language and named counts of plain values (board conduction/PtChrome).
	 *
	 * @return void
	 */
	public function testAPortalSummarisesADropdown(): void {
		$project = (new PortalResidentMenu())->project(
			portal: [
				'residentMenu' => [
					'summaries' => [
						'pipelinq:organisationRequests' => [
							'texts'  => ['nl' => ' {count} open, {waiting} wachten op jou ', 'english' => 'Bad'],
							'counts' => [
								'waiting'  => ['status' => ['awaiting_customer', ['nested']]],
								'count'    => ['status' => ['open']],
								'bad name' => ['status' => ['open']],
								'empty'    => ['status' => []],
							],
						],
						'pipelinq:contracts'            => ['texts' => ['nl' => '{count} te tekenen']],
						'/aanvragen'                    => ['texts' => ['nl' => 'Geen item']],
						'pipelinq:noText'               => ['counts' => ['waiting' => ['status' => ['x']]]],
						'pipelinq:notAMap'              => 'x',
					],
				],
			]
		);
		$this->assertSame(
			expected: [
				'pipelinq:organisationRequests' => [
					'texts'  => ['nl' => '{count} open, {waiting} wachten op jou'],
					'counts' => ['waiting' => ['status' => ['awaiting_customer']]],
				],
				'pipelinq:contracts'            => ['texts' => ['nl' => '{count} te tekenen']],
			],
			actual: $project['summaries']
		);
		$this->assertArrayNotHasKey(key: 'summaries', array: (new PortalResidentMenu())->project(portal: ['residentMenu' => ['summaries' => 'x']]));
	}//end testAPortalSummarisesADropdown()

	/**
	 * A summary text may give a singular and a plural form and the count that
	 * decides; a text missing a form, or naming a bad count, is left out.
	 *
	 * @return void
	 */
	public function testASummaryTextMayHaveASingularAndAPluralForm(): void {
		$project = (new PortalResidentMenu())->project(
			portal: [
				'residentMenu' => [
					'summaries' => [
						'pipelinq:organisationRequests' => [
							'texts' => [
								'nl'      => [
									'by'    => 'waiting',
									'one'   => ' {count} open, waarvan {waiting} wacht op jou ',
									'other' => '{count} open, waarvan {waiting} wachten op jou',
								],
								'en'      => ['one' => '{count} ticket', 'other' => '{count} tickets'],
								'de'      => ['one' => 'nur eine Form'],
								'fr'      => ['by' => 'bad name', 'one' => 'un', 'other' => 'des'],
								'english' => ['one' => 'a', 'other' => 'b'],
							],
						],
					],
				],
			]
		);
		$this->assertSame(
			expected: [
				'pipelinq:organisationRequests' => [
					'texts' => [
						'nl' => [
							'one'   => '{count} open, waarvan {waiting} wacht op jou',
							'other' => '{count} open, waarvan {waiting} wachten op jou',
							'by'    => 'waiting',
						],
						'en' => ['one' => '{count} ticket', 'other' => '{count} tickets', 'by' => 'count'],
					],
				],
			],
			actual: $project['summaries']
		);
	}//end testASummaryTextMayHaveASingularAndAPluralForm()

	/**
	 * A portal's counts of contributed pages keep only `app:page` names with
	 * a usable collection, a `where` of plain values and a plain label.
	 *
	 * @return void
	 */
	public function testAPortalCountsAContributedPage(): void {
		$project = (new PortalResidentMenu())->project(
			portal: [
				'residentMenu' => [
					'badges' => [
						'pipelinq:organisationRequests' => [
							'collection' => ' clientRequests ',
							'where'      => [
								'status'   => ['new', ' open ', '', ['x']],
								'bad key!' => ['a'],
								'kind'     => 'not a list',
								'empty'    => [],
							],
							'label'      => ' {count} open ',
							'extra'      => 'dropped',
						],
						'pipelinq:contracts'            => ['collection' => ''],
						'shillinq:salesInvoices'        => ['collection' => 'bad id!'],
						'inbox'                         => ['collection' => 'threads'],
						'keepiq:credentialHandovers'    => 'not a count',
						'stackiq:clientEnvironments'    => ['collection' => 'clientEnvironments'],
					],
				],
			]
		);
		$this->assertSame(
			expected: [
				'pipelinq:organisationRequests' => [
					'collection' => 'clientRequests',
					'where'      => ['status' => ['new', 'open']],
					'label'      => '{count} open',
				],
				'stackiq:clientEnvironments'    => ['collection' => 'clientEnvironments'],
			],
			actual: $project['badges']
		);
		$this->assertArrayNotHasKey(key: 'badges', array: (new PortalResidentMenu())->project(portal: ['residentMenu' => ['badges' => 'x']]));
	}//end testAPortalCountsAContributedPage()
}//end class
