<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\CaseWriteRun;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Controller\CaseWriteRun
 */
class CaseWriteRunTest extends TestCase {
	public function testTheRouteTargetIsSpreadOverTheRun(): void {
		$run = new CaseWriteRun(
			context: ['subject' => 'bsn:1'],
			target: ['register' => 'zaken', 'schema' => 'zaak', 'id' => 'abc-1']
		);

		$this->assertSame(['subject' => 'bsn:1'], $run->context);
		$this->assertSame('zaken', $run->register);
		$this->assertSame('zaak', $run->schema);
		$this->assertSame('abc-1', $run->id);
		$this->assertSame('', $run->act);
		$this->assertSame('', $run->occurredAt);
	}
}
