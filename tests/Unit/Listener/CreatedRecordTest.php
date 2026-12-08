<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\Portaliq\Listener\CreatedRecord;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Listener\CreatedRecord
 */
class CreatedRecordTest extends TestCase {
	public function testItHoldsTheRecordAndItsId(): void {
		$record = new CreatedRecord(data: ['title' => 'Melding'], recordId: 'uuid-1');

		$this->assertSame(['title' => 'Melding'], $record->data);
		$this->assertSame('uuid-1', $record->recordId);
	}
}
