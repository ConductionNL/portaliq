<?php

/**
 * ActionReminderJob: the daily job that sends the due action and plan-end reminders.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\BackgroundJob
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\BackgroundJob;

use OCA\Portaliq\BackgroundJob\ActionReminderJob;
use OCA\Portaliq\Kernel\Contracts\ActionReminderServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PlanEndReminderServiceInterface;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * The daily reminder job.
 */
#[CoversClass(ActionReminderJob::class)]
class ActionReminderJobTest extends TestCase {
	/**
	 * The job is scheduled once a day.
	 *
	 * @return void
	 */
	public function testTheJobRunsOnceADay(): void {
		$job = new ActionReminderJob(
			time: $this->createMock(originalClassName: ITimeFactory::class),
			reminders: $this->createMock(originalClassName: ActionReminderServiceInterface::class),
			planReminders: $this->createMock(originalClassName: PlanEndReminderServiceInterface::class)
		);

		$this->assertSame(expected: 86400, actual: $job->getInterval());
	}//end testTheJobRunsOnceADay()

	/**
	 * A run sends both kinds of reminder once, for today.
	 *
	 * @return void
	 */
	public function testARunSendsBothKindsOfReminderOnce(): void {
		$reminders = $this->createMock(originalClassName: ActionReminderServiceInterface::class);
		$reminders->expects($this->once())->method('remindDue')->with()->willReturn(2);
		$planReminders = $this->createMock(originalClassName: PlanEndReminderServiceInterface::class);
		$planReminders->expects($this->once())->method('remindDue')->with()->willReturn(1);

		$job = new ActionReminderJob(
			time: $this->createMock(originalClassName: ITimeFactory::class),
			reminders: $reminders,
			planReminders: $planReminders
		);

		(new ReflectionMethod($job, 'run'))->invoke($job, null);
	}//end testARunSendsBothKindsOfReminderOnce()
}//end class
