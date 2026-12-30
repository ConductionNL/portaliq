<?php

/**
 * MediaUsageJob: the hourly recount of the media library's usage counts.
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
 *
 * @spec openspec/changes/media-usage-count/specs/site-page-seo-history-and-media/spec.md#requirement-a-media-item-knows-how-many-records-use-it-req-mu-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\BackgroundJob;

use OCA\Portaliq\BackgroundJob\MediaUsageJob;
use OCA\Portaliq\Kernel\Contracts\MediaUsageInterface;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * The media usage job.
 */
class MediaUsageJobTest extends TestCase {
	/**
	 * The job recounts the library once when it runs.
	 *
	 * @return void
	 */
	public function testRunRefreshesTheUsageCountsOnce(): void {
		$usage = $this->createMock(originalClassName: MediaUsageInterface::class);
		$usage->expects($this->once())->method(constraint: 'refresh')->willReturn(3);

		$job = new MediaUsageJob(time: $this->createMock(originalClassName: ITimeFactory::class), usage: $usage);
		$run = new ReflectionMethod(objectOrMethod: $job, method: 'run');
		$run->invoke($job, null);
	}//end testRunRefreshesTheUsageCountsOnce()

	/**
	 * The job is scheduled once an hour.
	 *
	 * @return void
	 */
	public function testTheJobRunsOnceAnHour(): void {
		$job = new MediaUsageJob(
			time: $this->createMock(originalClassName: ITimeFactory::class),
			usage: $this->createMock(originalClassName: MediaUsageInterface::class)
		);

		$this->assertSame(expected: 3600, actual: $job->getInterval());
	}//end testTheJobRunsOnceAnHour()
}//end class
