<?php

/**
 * Tests for the run state holders of the contribution, case and listener steps.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Contribution\PublicRecordsRun;
use OCA\Portaliq\Contribution\TimelineProviderMethod;
use OCA\Portaliq\Controller\MyCasesRun;
use OCA\Portaliq\Listener\RecordChange;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * RecordChange, MyCasesRun and PublicRecordsRun keep what they are built with and start their working state empty.
 */
class RunStateHoldersTest extends TestCase {

	/**
	 * A record change keeps the record before and after, its uuid and its organisation apart.
	 *
	 * @return void
	 */
	public function testARecordChangeKeepsBeforeAndAfterApart(): void {
		$change = new RecordChange(
			newData: ['status' => 'closed'],
			oldData: ['status' => 'open'],
			recordId: 'uuid-1',
			organisation: 'org-1',
		);

		$this->assertSame(expected: ['status' => 'closed'], actual: $change->newData);
		$this->assertSame(expected: ['status' => 'open'], actual: $change->oldData);
		$this->assertSame(expected: 'uuid-1', actual: $change->recordId);
		$this->assertSame(expected: 'org-1', actual: $change->organisation);
	}

	/**
	 * A my-cases run keeps the subject and the aggregate, and starts with no hidden types, rows or mandates.
	 *
	 * @return void
	 */
	public function testAMyCasesRunStartsEmpty(): void {
		$run = new MyCasesRun(subject: ['sub' => 'sanne'], aggregate: ['contributions' => []]);

		$this->assertSame(expected: ['sub' => 'sanne'], actual: $run->subject);
		$this->assertSame(expected: ['contributions' => []], actual: $run->aggregate);
		$this->assertSame(expected: [], actual: $run->hidden);
		$this->assertSame(expected: [], actual: $run->rows);
		$this->assertSame(expected: [], actual: $run->held);
	}

	/**
	 * A my-cases run collects its rows and mandates as the steps write them.
	 *
	 * @return void
	 */
	public function testAMyCasesRunCollectsWhatTheStepsWrite(): void {
		$run         = new MyCasesRun(subject: [], aggregate: []);
		$run->hidden = ['type-a'];
		$run->rows[] = ['id' => 'c1'];
		$run->held   = [['id' => 'm1']];

		$this->assertSame(expected: ['type-a'], actual: $run->hidden);
		$this->assertSame(expected: [['id' => 'c1']], actual: $run->rows);
		$this->assertSame(expected: [['id' => 'm1']], actual: $run->held);
	}

	/**
	 * A public-records run keeps its provider and method check, and has kept no ids yet.
	 *
	 * @return void
	 */
	public function testAPublicRecordsRunHasSeenNoIdsYet(): void {
		$provider = new stdClass();
		$methods  = $this->createMock(originalClassName: TimelineProviderMethod::class);
		$run      = new PublicRecordsRun(provider: $provider, methods: $methods);

		$this->assertSame(expected: $provider, actual: $run->provider);
		$this->assertSame(expected: $methods, actual: $run->methods);
		$this->assertSame(expected: [], actual: $run->seen);
	}
}
