<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use DateTimeImmutable;
use OCA\Portaliq\Service\Identity\ClaimAttempts;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCP\ICacheFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * ClaimAttempts without a session token id: only the account counts, and the
 * session cache is never asked.
 */
#[CoversClass(ClaimAttempts::class)]
class ClaimAttemptsSessionTest extends TestCase {

	public function testWithoutATokenIdOnlyTheAccountIsCounted(): void {
		$now = new DateTimeImmutable('2026-10-05T10:00:00+00:00');

		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->once())->method('updateObject')->with(
			'portaliq',
			'portalAccount',
			'',
			'',
			'',
			'acc-1',
			['claimAttempts' => 1, 'claimAttemptsSince' => '2026-10-05T10:00:00+00:00']
		);
		$cache = $this->createMock(ICacheFactory::class);
		$cache->expects($this->never())->method('createDistributed');

		$attempts = new ClaimAttempts($writer, $cache);
		$attempts->fail(account: [], accountId: 'acc-1', jti: '', now: $now);

		$this->assertFalse($attempts->locked(account: [], jti: '', now: $now));
	}//end testWithoutATokenIdOnlyTheAccountIsCounted()
}//end class
