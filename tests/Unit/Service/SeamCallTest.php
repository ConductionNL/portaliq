<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\SeamCall;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\SeamCall
 */
class SeamCallTest extends TestCase {
	public function testANewCallCarriesMethodAndRouteWithEmptyDefaults(): void {
		$call = new SeamCall(method: 'POST', route: 'tasks.index');

		$this->assertSame('POST', $call->method);
		$this->assertSame('tasks.index', $call->route);
		$this->assertSame([], $call->parameters);
		$this->assertNull($call->multipart);
		$this->assertSame('', $call->url);
	}
}
