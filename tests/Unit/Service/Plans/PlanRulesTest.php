<?php

/**
 * Portaliq Plan Rules Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Plans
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t03
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Plans;

use OCA\Portaliq\Service\Plans\PlanRules;
use PHPUnit\Framework\TestCase;

/**
 * The dates and counts of a plan: REQ-SPL-002 and REQ-SPL-004.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md
 */
class PlanRulesTest extends TestCase {

	/**
	 * A template becomes an end date and actions with end dates, from the start day.
	 *
	 * @return void
	 */
	public function testATemplateBecomesDatesFromTheStartDay(): void {
		$template = ['durationDays' => 56, 'actions' => [
			['title' => 'Brieven verzamelen', 'kind' => 'once', 'offsetDays' => 7],
			['title' => ' Budget bijhouden ', 'kind' => 'recurring', 'offsetDays' => 28],
			['title' => '', 'offsetDays' => 1],
			['kind' => 'once'],
			'text',
			['title' => 'Zonder offset'],
			['title' => 'Terug in de tijd', 'offsetDays' => -5],
		]];
		$out = (new PlanRules())->expand(template: $template, today: '2026-09-01');
		$this->assertSame('2026-10-27', $out['endDate'], '1 September plus 56 days');
		$this->assertSame(
			[
				['title' => 'Brieven verzamelen', 'kind' => 'once', 'endDate' => '2026-09-08'],
				['title' => 'Budget bijhouden', 'kind' => 'recurring', 'endDate' => '2026-09-29'],
				['title' => 'Zonder offset', 'kind' => 'once', 'endDate' => '2026-09-01'],
				['title' => 'Terug in de tijd', 'kind' => 'once', 'endDate' => '2026-09-01'],
			],
			$out['actions']
		);
		$this->assertSame('2026-02-28', (new PlanRules())->expand(template: ['durationDays' => 0], today: '2026-01-03')['endDate'], 'no duration: 56 days');
		$many = ['actions' => array_fill(0, 30, ['title' => 'x'])];
		$this->assertCount(PlanRules::MAX_TEMPLATE_ACTIONS, (new PlanRules())->expand(template: $many, today: '2026-09-01')['actions']);
	}//end testATemplateBecomesDatesFromTheStartDay()

	/**
	 * Days left count whole days, negative after the end, null for no date.
	 *
	 * @return void
	 */
	public function testDaysLeft(): void {
		$this->assertSame(12, (new PlanRules())->daysLeft(endDate: '2026-10-20', today: '2026-10-08'));
		$this->assertSame(0, (new PlanRules())->daysLeft(endDate: '2026-10-08T23:00:00+02:00', today: '2026-10-08'));
		$this->assertSame(-3, (new PlanRules())->daysLeft(endDate: '2026-10-05', today: '2026-10-08'));
		$this->assertNull((new PlanRules())->daysLeft(endDate: '', today: '2026-10-08'));
		$this->assertNull((new PlanRules())->daysLeft(endDate: '2026-10-20', today: 'today'));
	}//end testDaysLeft()

	/**
	 * A running plan with open actions asks for action in its last 14 days.
	 *
	 * @return void
	 */
	public function testAPlanAsksForActionInItsLastFourteenDays(): void {
		$plan = ['status' => 'running', 'endDate' => '2026-10-20'];
		$this->assertTrue((new PlanRules())->needsAction(plan: $plan, openActions: 3, today: '2026-10-08'), 'twelve days left');
		$this->assertTrue((new PlanRules())->needsAction(plan: $plan, openActions: 1, today: '2026-10-06'), 'exactly fourteen');
		$this->assertFalse((new PlanRules())->needsAction(plan: $plan, openActions: 1, today: '2026-10-05'), 'fifteen');
		$this->assertFalse((new PlanRules())->needsAction(plan: $plan, openActions: 0, today: '2026-10-08'), 'nothing open');
		$this->assertFalse((new PlanRules())->needsAction(plan: $plan, openActions: 3, today: '2026-10-21'), 'past the end');
		$this->assertFalse((new PlanRules())->needsAction(plan: ['status' => 'done'] + $plan, openActions: 3, today: '2026-10-08'));
		$this->assertFalse((new PlanRules())->needsAction(plan: ['status' => 'running'], openActions: 3, today: '2026-10-08'), 'no end date');
		$this->assertSame('action', (new PlanRules())->stateOf(plan: $plan, openActions: 3, today: '2026-10-08'));
		$this->assertSame('running', (new PlanRules())->stateOf(plan: $plan, openActions: 3, today: '2026-09-01'));
		$this->assertSame('done', (new PlanRules())->stateOf(plan: ['status' => 'done'] + $plan, openActions: 3, today: '2026-10-08'));
	}//end testAPlanAsksForActionInItsLastFourteenDays()

	/**
	 * One reminder per end date: a sent mark stops it, and clearing the mark allows the next.
	 *
	 * @return void
	 */
	public function testOneReminderPerEndDate(): void {
		$plan = ['status' => 'running', 'endDate' => '2026-10-20'];
		$this->assertTrue((new PlanRules())->reminderDue(plan: $plan, openActions: 3, today: '2026-10-08'));
		$sent = $plan + ['endReminderSentAt' => '2026-10-08T07:00:00+00:00'];
		$this->assertFalse((new PlanRules())->reminderDue(plan: $sent, openActions: 3, today: '2026-10-09'));
		$this->assertTrue((new PlanRules())->reminderDue(plan: ['endDate' => '2026-11-01', 'endReminderSentAt' => null] + $sent, openActions: 3, today: '2026-10-20'), 'a new end date, a cleared mark');
	}//end testOneReminderPerEndDate()

	/**
	 * A done plan stays a year after it was done.
	 *
	 * @return void
	 */
	public function testADonePlanStaysAYear(): void {
		$done = ['status' => 'done', 'doneAt' => '2026-01-10T12:00:00+01:00'];
		$this->assertTrue((new PlanRules())->visible(plan: $done, today: '2027-01-10'));
		$this->assertFalse((new PlanRules())->visible(plan: $done, today: '2027-01-11'));
		$this->assertTrue((new PlanRules())->visible(plan: ['status' => 'running'], today: '2030-01-01'));
		$this->assertTrue((new PlanRules())->visible(plan: ['status' => 'done'], today: '2030-01-01'), 'no done date: kept');
	}//end testADonePlanStaysAYear()

	/**
	 * Every template expands exactly as recorded.
	 *
	 * @return void
	 */
	public function testEveryTemplateExpandsAsRecorded(): void {
		$r = new PlanRules();
		$actions = [
			['title' => ' One ', 'kind' => 'recurring', 'offsetDays' => 3],
			['title' => '', 'offsetDays' => 1],
			['title' => '   '],
			'not an action',
			['title' => 5],
			['title' => str_repeat('é', 250), 'kind' => 'weekly', 'offsetDays' => -4],
			['title' => 'Two', 'offsetDays' => '10'],
		];
		for ($i = 0; $i < 20; $i++) {
			$actions[] = ['title' => "Filler $i"];
		}
		$cases = [
			[['durationDays' => 10, 'actions' => $actions], '2026-02-27'],
			[['durationDays' => 0], '2026-02-27'],
			[['durationDays' => '-3', 'actions' => 'x'], '2026-12-30'],
			[[], '2026-01-01'],
		];

		$expected = [
			'{"endDate":"2026-03-09","actions":[{"title":"One","kind":"recurring","endDate":"2026-03-02"},{"title":"éééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééééé","kind":"once","endDate":"2026-02-27"},{"title":"Two","kind":"once","endDate":"2026-03-09"},{"title":"Filler 0","kind":"once","endDate":"2026-02-27"},{"title":"Filler 1","kind":"once","endDate":"2026-02-27"},{"title":"Filler 2","kind":"once","endDate":"2026-02-27"},{"title":"Filler 3","kind":"once","endDate":"2026-02-27"},{"title":"Filler 4","kind":"once","endDate":"2026-02-27"},{"title":"Filler 5","kind":"once","endDate":"2026-02-27"},{"title":"Filler 6","kind":"once","endDate":"2026-02-27"},{"title":"Filler 7","kind":"once","endDate":"2026-02-27"},{"title":"Filler 8","kind":"once","endDate":"2026-02-27"},{"title":"Filler 9","kind":"once","endDate":"2026-02-27"},{"title":"Filler 10","kind":"once","endDate":"2026-02-27"},{"title":"Filler 11","kind":"once","endDate":"2026-02-27"},{"title":"Filler 12","kind":"once","endDate":"2026-02-27"},{"title":"Filler 13","kind":"once","endDate":"2026-02-27"},{"title":"Filler 14","kind":"once","endDate":"2026-02-27"},{"title":"Filler 15","kind":"once","endDate":"2026-02-27"},{"title":"Filler 16","kind":"once","endDate":"2026-02-27"}]}',
			'{"endDate":"2026-04-24","actions":[]}',
			'{"endDate":"2027-02-24","actions":[]}',
			'{"endDate":"2026-02-26","actions":[]}',
		];
		foreach ($cases as $index => [$template, $today]) {
			$this->assertSame($expected[$index], json_encode($r->expand(template: $template, today: $today), JSON_UNESCAPED_UNICODE), 'case ' . $index);
		}
	}//end testEveryTemplateExpandsAsRecorded()
}//end class
