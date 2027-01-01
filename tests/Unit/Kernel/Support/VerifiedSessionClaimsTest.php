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
 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#1
 */
class VerifiedSessionClaimsTest extends TestCase {

	/**
	 * Every test starts from a request that admitted no session.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		(new VerifiedSessionClaims())->forget();
	}//end setUp()

	/**
	 * A remembered company is answered for its own subject only, by every holder in the request.
	 *
	 * @return void
	 */
	public function testARememberedCompanyIsAnsweredForItsOwnSubjectOnly(): void {
		(new VerifiedSessionClaims())->remember(subject: ['subjectRef' => 's1', 'kvk' => '12345678']);
		$claims = new VerifiedSessionClaims();

		$this->assertSame(expected: '12345678', actual: $claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's1'));
		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's2'));
		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.kvk', subjectRef: ''));
		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.branch', subjectRef: 's1'));

		$claims->forget();
		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's1'));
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

		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's1'));
		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 's2'));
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

	/**
	 * A session signed in with the resident's own Nextcloud account names that user; no other session does.
	 *
	 * @return void
	 */
	public function testOnlyANextcloudSessionNamesItsNextcloudUser(): void {
		$claims = new VerifiedSessionClaims();
		$claims->remember(subject: ['subjectRef' => 'janneke', 'provider' => 'nextcloud']);
		$claims->remember(subject: ['subjectRef' => 'digid-123', 'provider' => 'digid']);
		$claims->remember(subject: ['subjectRef' => 'mark']);

		$this->assertSame(expected: 'janneke', actual: $claims->valueFor(scopeClaim: 'session.nextcloudUser', subjectRef: 'janneke'));
		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.nextcloudUser', subjectRef: 'digid-123'));
		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.nextcloudUser', subjectRef: 'mark'));
		$this->assertNull(actual: $claims->valueFor(scopeClaim: 'session.kvk', subjectRef: 'janneke'));
	}//end testOnlyANextcloudSessionNamesItsNextcloudUser()

	/**
	 * A resolved subject answers its Nextcloud user directly, and a provider that is not a string answers nothing.
	 *
	 * @return void
	 */
	public function testAResolvedSubjectAnswersItsNextcloudUser(): void {
		$claims = new VerifiedSessionClaims();

		$signedIn = ['subjectRef' => 'janneke', 'provider' => 'nextcloud'];
		$this->assertSame(expected: 'janneke', actual: $claims->valueOf(scopeClaim: 'session.nextcloudUser', subject: $signedIn));
		$this->assertNull(actual: $claims->valueOf(scopeClaim: 'session.nextcloudUser', subject: ['subjectRef' => 'janneke', 'provider' => ['nextcloud']]));
		$this->assertNull(actual: $claims->valueOf(scopeClaim: 'session.nextcloudUser', subject: ['provider' => 'nextcloud']));
		$this->assertNull(actual: $claims->valueOf(scopeClaim: 'session.nextcloudUser', subject: ['subjectRef' => 42, 'provider' => 'nextcloud']));
	}//end testAResolvedSubjectAnswersItsNextcloudUser()
}//end class
