<?php

/**
 * Unit tests for TaskTodayKeys.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\CollectionProjection;
use OCA\Portaliq\Contribution\ListBlockNormaliser;
use OCA\Portaliq\Contribution\TaskTodayKeys;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A tasks block's `today: {weekdays, doneDates}` is kept only when it fits.
 */
#[CoversClass(TaskTodayKeys::class)]
#[UsesClass(CollectionProjection::class)]
#[UsesClass(ListBlockNormaliser::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Contribution\BoardKeys::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Contribution\RecordScopeNormaliser::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Contribution\SchoolBlockKeys::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Contribution\TaskTitleTemplate::class)]
class TaskTodayKeysTest extends TestCase {

	/**
	 * Every declared value is kept or dropped exactly as recorded.
	 *
	 * @return void
	 */
	public function testEveryDeclaredValueIsAsRecorded(): void {
		$keys    = new TaskTodayKeys();
		$fields  = ['fields' => ['workdays', 'hourDayDates', 'title']];
		$wanted  = ['today' => ['weekdays' => 'workdays', 'doneDates' => 'hourDayDates']];
		$period  = ['fields' => ['workdays', 'hourDayDates', 'periodFrom', 'periodTo']];
		$both    = ['weekdays' => 'workdays', 'doneDates' => 'hourDayDates'];
		$cases   = [
			[['weekdays' => 'workdays', 'doneDates' => 'hourDayDates'], $fields, $wanted],
			[['weekdays' => 'workdays', 'doneDates' => 'hourDayDates', 'other' => 'x'], $fields, $wanted],
			[['weekdays' => 'workdays', 'doneDates' => 'hourDayDates'], [], $wanted],
			[['weekdays' => 'workdays', 'doneDates' => 'missing'], $fields, []],
			[['weekdays' => 'missing', 'doneDates' => 'hourDayDates'], $fields, []],
			[['weekdays' => 'workdays'], $fields, []],
			[['doneDates' => 'hourDayDates'], $fields, []],
			[['weekdays' => '1workdays', 'doneDates' => 'hourDayDates'], [], []],
			[['weekdays' => 'work.days', 'doneDates' => 'hourDayDates'], [], []],
			[['weekdays' => ['workdays'], 'doneDates' => 'hourDayDates'], $fields, []],
			[['weekdays' => '', 'doneDates' => 'hourDayDates'], [], []],
			[$both + ['from' => 'periodFrom', 'until' => 'periodTo'], $period, ['today' => $both + ['from' => 'periodFrom', 'until' => 'periodTo']]],
			[$both + ['from' => 'missing', 'until' => 'periodTo'], $period, ['today' => $both + ['until' => 'periodTo']]],
			[['weekdays' => 'workdays', 'doneDates' => 'hourDayDates', 'from' => 7], $period, $wanted],
			['workdays', $fields, []],
			[true, $fields, []],
			[null, $fields, []],
		];
		foreach ($cases as $index => [$declared, $collection, $expected]) {
			$this->assertSame(expected: $expected, actual: $keys->keys(declared: $declared, collection: $collection), message: 'case '.$index);
		}
	}//end testEveryDeclaredValueIsAsRecorded()

	/**
	 * The tasks block carries the key and a plain title sentence; without
	 * them it keeps the shape it had.
	 *
	 * @return void
	 */
	public function testTheTasksBlockCarriesTheKeyAndAPlainTitle(): void {
		$normaliser  = new ListBlockNormaliser();
		$collections = [['id' => 'studentBpvPlacements', 'fields' => ['workdays', 'hourDayDates', 'trainingCompanyName']]];
		$declared    = [
			'type' => 'tasks',
			'collection' => 'studentBpvPlacements',
			'display' => 'highlight',
			'buttonLabel' => 'Write today\'s hours',
			'titleTemplate' => 'Your hours for today are not written yet',
			'today' => ['weekdays' => 'workdays', 'doneDates' => 'hourDayDates'],
		];

		$block = $normaliser->tasksBlock(block: $declared, collections: $collections);
		$this->assertNotNull(actual: $block);
		$this->assertSame(expected: ['weekdays' => 'workdays', 'doneDates' => 'hourDayDates'], actual: $block['today']);
		$this->assertSame(expected: 'Your hours for today are not written yet', actual: $block['titleTemplate']);

		unset($declared['today'], $declared['titleTemplate']);
		$plain = $normaliser->tasksBlock(block: $declared, collections: $collections);
		$this->assertNotNull(actual: $plain);
		$this->assertArrayNotHasKey(key: 'today', array: $plain);
		$this->assertArrayNotHasKey(key: 'titleTemplate', array: $plain);
	}//end testTheTasksBlockCarriesTheKeyAndAPlainTitle()
}//end class
