<?php

/**
 * TaskCompletionRun: the state of one task completion.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\TaskCompletionRun;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests for TaskCompletionRun.
 */
#[CoversClass(TaskCompletionRun::class)]
class TaskCompletionRunTest extends TestCase {

	/**
	 * A run keeps the subject and addressed uuid, and starts without files
	 * or a completed uuid.
	 *
	 * @return void
	 */
	public function testARunStartsEmpty(): void {
		$run = new TaskCompletionRun(subject: ['sub' => 'u1'], uuid: 'task-1');

		$this->assertSame(['sub' => 'u1'], $run->subject);
		$this->assertSame('task-1', $run->uuid);
		$this->assertSame([], $run->files);
		$this->assertSame('', $run->taskUuid);
	}//end testARunStartsEmpty()
}//end class
