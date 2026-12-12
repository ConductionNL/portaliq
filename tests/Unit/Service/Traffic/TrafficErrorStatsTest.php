<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Traffic;

use OCA\Portaliq\Service\Traffic\TrafficErrorStats;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Traffic\TrafficErrorStats
 */
class TrafficErrorStatsTest extends TestCase {
	public function testParamsThatAreNoListCountAsAScriptErrorWithoutSource(): void {
		$rows = (new TrafficErrorStats())->rows(sessions: [[
			'events' => [
				['name' => TrafficErrorStats::EVENT, 'params' => 'broken', 'pagePath' => '/home'],
				['name' => TrafficErrorStats::EVENT, 'pagePath' => '/home'],
				['name' => 'page_view', 'params' => ['message' => 'ignored']],
			],
		]]);

		$this->assertSame([['message' => 'Script error', 'source' => '', 'hits' => 2, 'pages' => ['/home']]], $rows);
	}
}
