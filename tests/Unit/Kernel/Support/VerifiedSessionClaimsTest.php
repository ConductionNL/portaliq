<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Kernel\Support;

use OCA\Portaliq\Kernel\Support\VerifiedSessionClaims;
use PHPUnit\Framework\TestCase;

/**
 * The holder answers only for subjects it was told about, and only `session.kvk`.
 *
 * @spec openspec/changes/scope-by-the-session-company/tasks.md#1
 */
class VerifiedSessionClaimsTest extends TestCase {

	/**
	 * A remembered company is answered for its own subject only.
	 *
	 * @return void
	 */
	public function testARememberedCompanyIsAnsweredForItsOwnSubjectOnly(): void {
		$claims = new VerifiedSessionClaims();
		$claims->remember(subject: ['subjectRef' => 's1', 'kvk' => '12345678']);

		$this->assertSame('12345678', $claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's1'));
		$this->assertNull($claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's2'));
		$this->assertNull($claims->valueFor(scopeClaim: 'session.kvk', subjectRef: ''));
		$this->assertNull($claims->valueFor(scopeClaim: 'session.branch', subjectRef: 's1'));
	}//end testARememberedCompanyIsAnsweredForItsOwnSubjectOnly()

	/**
	 * A malformed or absent number, and a subject without a reference, give nothing.
	 *
	 * @return void
	 */
	public function testAMalformedNumberOrAMissingSubjectGivesNothing(): void {
		$claims = new VerifiedSessionClaims();
		$claims->remember(subject: ['subjectRef' => 's1', 'kvk' => "12345678\n"]);
		$claims->remember(subject: ['subjectRef' => 's2', 'kvk' => 12345678]);
		$claims->remember(subject: ['kvk' => '12345678']);

		$this->assertNull($claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's1'));
		$this->assertNull($claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's2'));
	}//end testAMalformedNumberOrAMissingSubjectGivesNothing()

	/**
	 * Only the `session.` prefix names a session claim.
	 *
	 * @return void
	 */
	public function testOnlyTheSessionPrefixNamesASessionClaim(): void {
		$claims = new VerifiedSessionClaims();
		$this->assertTrue(condition: $claims->names(scopeClaim: 'session.kvk'));
		$this->assertFalse(condition: $claims->names(scopeClaim: 'kvk'));
		$this->assertFalse(condition: $claims->names(scopeClaim: 'shillinq.session'));
	}//end testOnlyTheSessionPrefixNamesASessionClaim()
}//end class
