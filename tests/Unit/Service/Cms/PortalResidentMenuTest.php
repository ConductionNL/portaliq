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
	 * The groups go in the header bar only when the portal says so with a
	 * real true, never on a string or a number.
	 *
	 * @return void
	 */
	public function testTheGroupsGoInTheHeaderOnlyWhenThePortalSaysSo(): void {
		$menu = new PortalResidentMenu();

		$this->assertSame(expected: ['inHeader' => true], actual: $menu->project(portal: ['residentMenu' => ['inHeader' => true]]));
		$this->assertSame(expected: [], actual: $menu->project(portal: ['residentMenu' => ['inHeader' => false]]));
		$this->assertSame(expected: [], actual: $menu->project(portal: ['residentMenu' => ['inHeader' => 'yes']]));
		$this->assertSame(expected: [], actual: $menu->project(portal: ['residentMenu' => ['inHeader' => 1]]));
	}//end testTheGroupsGoInTheHeaderOnlyWhenThePortalSaysSo()

	/**
	 * At most 12 groups of 20 items, and at most 40 left-out items, each once.
	 *
	 * @return void
	 */
	public function testTheLimitsHold(): void {
		$items   = array_map(static fn (int $n): string => 'item-'.$n, range(1, 45));
		$groups  = array_fill(0, 15, ['title' => 'Groep', 'items' => $items]);
		$leave   = array_merge(['tasks', 'tasks'], $items);
		$project = (new PortalResidentMenu())->project(portal: ['residentMenu' => ['groups' => $groups, 'leaveOut' => $leave]]);

		$this->assertCount(12, $project['groups']);
		$this->assertCount(20, $project['groups'][0]['items']);
		$this->assertSame(array_merge(['tasks'], array_slice($items, 0, 38)), $project['leaveOut']);
	}//end testTheLimitsHold()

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
}//end class
