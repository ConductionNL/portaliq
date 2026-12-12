<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Traffic;

use OCA\Portaliq\Service\Traffic\TrafficJourneyStats;
use OCA\Portaliq\Service\Traffic\TrafficPagePath;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The per-page journey counts of a day's sessions.
 */
#[CoversClass(TrafficJourneyStats::class)]
#[UsesClass(TrafficPagePath::class)]
class TrafficJourneyStatsTest extends TestCase {

	/**
	 * An outbound click without a link URL is not counted; one whose URL
	 * sits in its params is.
	 *
	 * @return void
	 */
	public function testAnOutboundClickWithoutAUrlIsNotCounted(): void {
		$stats = (new TrafficJourneyStats())->pages(
			sessions: [[
				'visitor' => 'h1',
				'events' => [
					['name' => 'page_view', 'pageLocation' => 'https://p.example/a', 'sequence' => 0],
					['name' => 'outbound_click', 'pageLocation' => 'https://p.example/a', 'linkUrl' => '  ', 'sequence' => 1],
					['name' => 'outbound_click', 'pageLocation' => 'https://p.example/a', 'params' => ['link_url' => 'https://gov.example/x'], 'sequence' => 2],
				],
			]]
		);

		$this->assertCount(1, $stats['pages']);
		$this->assertSame('/a', $stats['pages'][0]['path']);
		$this->assertSame(1, $stats['pages'][0]['views']);
		$this->assertSame([['url' => 'https://gov.example/x', 'count' => 1]], $stats['pages'][0]['outbound']);
	}//end testAnOutboundClickWithoutAUrlIsNotCounted()
}//end class
