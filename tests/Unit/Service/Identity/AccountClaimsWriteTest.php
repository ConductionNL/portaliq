<?php

/**
 * Unit tests for AccountClaimsWrite: the change one claims write makes to a portal account.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\AccountClaimsWrite;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A claims write sets and clears an app's claims and moves the account's organisation only when it should.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
 */
#[CoversClass(AccountClaimsWrite::class)]
class AccountClaimsWriteTest extends TestCase {

	/**
	 * New claims are added under the app, beside the other apps' claims, which stay as they are.
	 *
	 * @return void
	 */
	public function testItAddsClaimsUnderTheAppAndKeepsOtherApps(): void {
		$write = new AccountClaimsWrite(appId: 'shillinq', values: ['role' => 'buyer']);

		$data = $write->data(account: ['claims' => ['pipelinq' => ['role' => 'client']]]);

		$this->assertSame(
			expected: ['claims' => ['pipelinq' => ['role' => 'client'], 'shillinq' => ['role' => 'buyer']]],
			actual: $data
		);
	}//end testItAddsClaimsUnderTheAppAndKeepsOtherApps()

	/**
	 * A null or empty value removes that claim and keeps the app's other claims.
	 *
	 * @return void
	 */
	public function testAnEmptyValueRemovesTheClaim(): void {
		$write = new AccountClaimsWrite(appId: 'shillinq', values: ['role' => null, 'seat' => '']);

		$data = $write->data(account: ['claims' => ['shillinq' => ['role' => 'buyer', 'seat' => 'seat-1', 'team' => 'north']]]);

		$this->assertSame(expected: ['claims' => ['shillinq' => ['team' => 'north']]], actual: $data);
	}//end testAnEmptyValueRemovesTheClaim()

	/**
	 * When the last claim of the app is removed, the app's entry is dropped from the claims.
	 *
	 * @return void
	 */
	public function testRemovingTheLastClaimDropsTheAppEntry(): void {
		$write = new AccountClaimsWrite(appId: 'shillinq', values: ['role' => null]);

		$data = $write->data(account: ['claims' => ['shillinq' => ['role' => 'buyer'], 'pipelinq' => ['role' => 'client']]]);

		$this->assertSame(expected: ['claims' => ['pipelinq' => ['role' => 'client']]], actual: $data);
	}//end testRemovingTheLastClaimDropsTheAppEntry()

	/**
	 * A write that changes nothing gives null, so the account is not saved.
	 *
	 * @return void
	 */
	public function testAWriteThatChangesNothingGivesNull(): void {
		$write = new AccountClaimsWrite(appId: 'shillinq', values: ['role' => 'buyer', 'seat' => null]);

		$this->assertNull(actual: $write->data(account: ['claims' => ['shillinq' => ['role' => 'buyer']]]));
		$this->assertNull(actual: (new AccountClaimsWrite(appId: 'shillinq', values: []))->data(account: []));
	}//end testAWriteThatChangesNothingGivesNull()

	/**
	 * A new organisation claim also moves the account to that organisation.
	 *
	 * @return void
	 */
	public function testANewOrganisationMovesTheAccount(): void {
		$write = new AccountClaimsWrite(appId: 'shillinq', values: ['clientOrganisation' => 'org-2']);

		$data = $write->data(account: ['clientOrganisation' => 'org-1', 'claims' => ['shillinq' => ['clientOrganisation' => 'org-1']]]);

		$this->assertSame(
			expected: ['clientOrganisation' => 'org-2', 'claims' => ['shillinq' => ['clientOrganisation' => 'org-2']]],
			actual: $data
		);
	}//end testANewOrganisationMovesTheAccount()

	/**
	 * Clearing the organisation claim unlinks the account only from the organisation this app linked.
	 *
	 * @return void
	 */
	public function testClearingTheOrganisationUnlinksOnlyWhatTheAppLinked(): void {
		$write = new AccountClaimsWrite(appId: 'shillinq', values: ['clientOrganisation' => '']);

		$linked = $write->data(account: ['clientOrganisation' => 'org-1', 'claims' => ['shillinq' => ['clientOrganisation' => 'org-1']]]);
		$this->assertSame(expected: ['clientOrganisation' => '', 'claims' => []], actual: $linked);

		$elsewhere = $write->data(account: ['clientOrganisation' => 'org-9', 'claims' => ['shillinq' => ['clientOrganisation' => 'org-1']]]);
		$this->assertSame(expected: ['claims' => []], actual: $elsewhere);
	}//end testClearingTheOrganisationUnlinksOnlyWhatTheAppLinked()

	/**
	 * An organisation the account already has changes only the claim, not the account's organisation.
	 *
	 * @return void
	 */
	public function testTheSameOrganisationOnlyChangesTheClaim(): void {
		$write = new AccountClaimsWrite(appId: 'shillinq', values: ['clientOrganisation' => 'org-1']);

		$data = $write->data(account: ['clientOrganisation' => 'org-1']);

		$this->assertSame(expected: ['claims' => ['shillinq' => ['clientOrganisation' => 'org-1']]], actual: $data);
	}//end testTheSameOrganisationOnlyChangesTheClaim()
}//end class
