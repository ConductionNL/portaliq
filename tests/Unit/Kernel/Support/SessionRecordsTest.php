<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Kernel\Support;

use OCA\Portaliq\Kernel\Support\SessionRecords;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalSessionRevoker;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Kernel\Support\SessionRecords
 */
class SessionRecordsTest extends TestCase {
	public function testAnEmptyJtiIsNeverLookedUpAndNeverActive(): void {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->expects($this->never())->method($this->anything());
		$revoker = $this->createMock(PortalSessionRevoker::class);
		$revoker->expects($this->never())->method($this->anything());
		$records = new SessionRecords(reader: $reader, revoker: $revoker);

		$this->assertFalse($records->isJtiActive(''));
		$this->assertNull($records->findSessionByJti(''));
	}
}
