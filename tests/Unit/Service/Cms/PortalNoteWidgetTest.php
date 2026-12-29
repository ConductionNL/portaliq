<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalNoteWidget;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A note's or overview block's widget reaches the site well formed only: a
 * library widget key (`nl...`) and plain props, lists of entries and
 * per-language words, each capped.
 */
class PortalNoteWidgetTest extends TestCase {

	private PortalNoteWidget $widgets;

	protected function setUp(): void {
		$this->widgets = new PortalNoteWidget();
	}//end setUp()

	public function testAWidgetKeepsItsKeyAndPlainProps(): void {
		$out = $this->widgets->project(
			widget: [
				'widgetKey' => ' nlOwnApps ',
				'props'     => [
					'label'   => ' Je omgeving ',
					'limit'   => 5,
					'ratio'   => 0.5,
					'open'    => true,
					'long'    => str_repeat('a', 90),
					'1bad'    => 'x',
					'nested'  => ['a' => 'b'],
					'nothing' => null,
					7         => 'x',
				],
			]
		);

		$this->assertSame(
			expected: ['widgetKey' => 'nlOwnApps', 'props' => ['label' => 'Je omgeving', 'limit' => 5, 'ratio' => 0.5, 'open' => true, 'long' => str_repeat('a', 80), 'nested' => ['a' => 'b']]],
			actual: $out
		);
	}//end testAWidgetKeepsItsKeyAndPlainProps()

	public function testAListPropKeepsItsEntriesAndTheirWords(): void {
		$out = $this->widgets->project(
			widget: [
				'widgetKey' => 'nlOwnPeople',
				'props'     => [
					'people' => [
						['name' => ' Noor ', 'role' => ['nl' => ' Je consultant ', 'en' => 'Your consultant', 'x y' => 'z', 'de' => 5], 'bad key' => 'x', 'n' => null, 'age' => 3],
						'x',
						['a', 'b'],
						['bad key' => 'x'],
					],
					'empty'  => [['bad key' => 'x']],
				],
			]
		);

		$this->assertSame(
			expected: ['people' => [['name' => 'Noor', 'role' => ['nl' => 'Je consultant', 'en' => 'Your consultant', 'de' => 5], 'age' => 3]]],
			actual: $out['props']
		);
	}//end testAListPropKeepsItsEntriesAndTheirWords()

	/**
	 * The apps table's actions, one link per state kind, reach the page whole.
	 *
	 * @return void
	 */
	public function testTheAppsTableActionsAreKeptAsEntries(): void {
		$actions = [
			['kind' => 'planned', 'label' => 'Bekijk het plan', 'labels' => ['en' => 'See the plan'], 'href' => '/mijn/stackiq/clientMaintenance'],
			['kind' => 'update', 'label' => 'Plan de update', 'labels' => ['en' => 'Plan the update'], 'href' => '/tickets/nieuw'],
		];
		$out     = $this->widgets->project(widget: ['widgetKey' => 'nlOwnApps', 'props' => ['display' => 'table', 'actions' => $actions]]);

		$this->assertSame(expected: $actions, actual: $out['props']['actions']);
		$this->assertSame(expected: 'table', actual: $out['props']['display']);
	}//end testTheAppsTableActionsAreKeptAsEntries()

	public function testEntriesStopAtTwelve(): void {
		$out = $this->widgets->project(widget: ['widgetKey' => 'nlX', 'props' => ['rows' => array_fill(0, 15, ['a' => 'b'])]]);

		$this->assertCount(expectedCount: 12, haystack: $out['props']['rows']);
	}//end testEntriesStopAtTwelve()

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function refusedWidgets(): array {
		return [
			'not an array'      => ['nlX'],
			'a list'            => [['nlX']],
			'no key'            => [['props' => []]],
			'key not a string'  => [['widgetKey' => 5]],
			'key not nl'        => [['widgetKey' => 'ownApps']],
			'key lower after nl' => [['widgetKey' => 'nlown']],
			'key with a dash'   => [['widgetKey' => 'nlOwn-Apps']],
		];
	}//end refusedWidgets()

	#[DataProvider('refusedWidgets')]
	public function testAWidgetWithoutALibraryKeyIsRefused(mixed $widget): void {
		$this->assertNull(actual: $this->widgets->project(widget: $widget));
	}//end testAWidgetWithoutALibraryKeyIsRefused()

	public function testPropsThatAreNoMapAreEmpty(): void {
		$this->assertSame(expected: ['widgetKey' => 'nlX', 'props' => []], actual: $this->widgets->project(widget: ['widgetKey' => 'nlX', 'props' => 'x']));
		$this->assertSame(expected: ['widgetKey' => 'nlX', 'props' => []], actual: $this->widgets->project(widget: ['widgetKey' => 'nlX']));
	}//end testPropsThatAreNoMapAreEmpty()

	public function testProjectAllTakesOneWidgetOrAListOfAtMostThree(): void {
		$one = ['widgetKey' => 'nlA'];
		$this->assertSame(expected: ['widgetKey' => 'nlA', 'props' => []], actual: $this->widgets->projectAll(widget: $one));
		$this->assertNull(actual: $this->widgets->projectAll(widget: 'x'));

		$list = $this->widgets->projectAll(widget: [['widgetKey' => 'bad'], $one, ['widgetKey' => 'nlB'], ['widgetKey' => 'nlC']]);
		$this->assertSame(
			expected: [['widgetKey' => 'nlA', 'props' => []], ['widgetKey' => 'nlB', 'props' => []]],
			actual: $list
		);
		$this->assertNull(actual: $this->widgets->projectAll(widget: [['widgetKey' => 'bad']]));
	}//end testProjectAllTakesOneWidgetOrAListOfAtMostThree()

	public function testOnBlockCarriesTheWidgetOrDropsTheBlock(): void {
		$this->assertSame(
			expected: ['type' => 'widget', 'widget' => ['widgetKey' => 'nlA', 'props' => []]],
			actual: $this->widgets->onBlock(one: ['type' => 'widget'], block: ['widget' => ['widgetKey' => 'nlA']])
		);
		$this->assertNull(actual: $this->widgets->onBlock(one: ['type' => 'widget'], block: []));
	}//end testOnBlockCarriesTheWidgetOrDropsTheBlock()
}//end class
