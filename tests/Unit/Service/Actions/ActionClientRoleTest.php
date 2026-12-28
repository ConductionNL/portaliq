<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Actions;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\Actions\ActionClientRole;
use PHPUnit\Framework\TestCase;

/**
 * An action's `clientRole` holds only for a person whose own account holds
 * that role in a client organisation (REQ-CSA-001).
 *
 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-an-action-may-require-a-client-role-req-csa-001
 */
class ActionClientRoleTest extends TestCase {

	private const SUBJECT = ['subjectRef' => 'client-7', 'organisation' => 'conduction'];

	/**
	 * The check around one account lookup.
	 *
	 * @param array<string, mixed>|null $account The account the lookup returns.
	 *
	 * @return ActionClientRole
	 */
	private function role(?array $account): ActionClientRole {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('findBySubjectRef')->with('client-7')->willReturn($account);

		return new ActionClientRole($accounts);
	}//end role()

	/**
	 * An action that asks no role holds without reading the account.
	 *
	 * @return void
	 */
	public function testAnActionWithoutARoleHoldsWithoutALookup(): void {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->expects($this->never())->method('findBySubjectRef');

		$this->assertTrue((new ActionClientRole($accounts))->holds(['id' => 'pay'], self::SUBJECT));
	}//end testAnActionWithoutARoleHoldsWithoutALookup()

	/**
	 * An administrator of a client organisation holds it.
	 *
	 * @return void
	 */
	public function testAnAdministratorHoldsIt(): void {
		$account = ['clientOrganisation' => 'client-org-1', 'clientRole' => 'administrator'];

		$this->assertTrue($this->role($account)->holds(['clientRole' => 'administrator'], self::SUBJECT));
	}//end testAnAdministratorHoldsIt()

	/**
	 * A member does not.
	 *
	 * @return void
	 */
	public function testAMemberDoesNotHoldIt(): void {
		$account = ['clientOrganisation' => 'client-org-1', 'clientRole' => 'member'];

		$this->assertFalse($this->role($account)->holds(['clientRole' => 'administrator'], self::SUBJECT));
	}//end testAMemberDoesNotHoldIt()

	/**
	 * An account outside any client organisation does not, even with the role written on it.
	 *
	 * @return void
	 */
	public function testAnAccountWithoutAClientOrganisationDoesNotHoldIt(): void {
		$account = ['clientOrganisation' => '', 'clientRole' => 'administrator'];

		$this->assertFalse($this->role($account)->holds(['clientRole' => 'administrator'], self::SUBJECT));
	}//end testAnAccountWithoutAClientOrganisationDoesNotHoldIt()

	/**
	 * No account, no role.
	 *
	 * @return void
	 */
	public function testAMissingAccountDoesNotHoldIt(): void {
		$this->assertFalse($this->role(null)->holds(['clientRole' => 'administrator'], self::SUBJECT));
	}//end testAMissingAccountDoesNotHoldIt()

	/**
	 * A subject without a subjectRef holds nothing, and nobody is looked up.
	 *
	 * @return void
	 */
	public function testASubjectWithoutAReferenceDoesNotHoldIt(): void {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->expects($this->never())->method('findBySubjectRef');

		$this->assertFalse((new ActionClientRole($accounts))->holds(['clientRole' => 'administrator'], ['organisation' => 'conduction']));
	}//end testASubjectWithoutAReferenceDoesNotHoldIt()

	/**
	 * A role name the portal does not know holds for nobody, an administrator included.
	 *
	 * @return void
	 */
	public function testAnUnknownRoleHoldsForNobody(): void {
		$account = ['clientOrganisation' => 'client-org-1', 'clientRole' => 'administrator'];

		$this->assertFalse($this->role($account)->holds(['clientRole' => 'Administrator'], self::SUBJECT));
		$this->assertFalse($this->role($account)->holds(['clientRole' => ['administrator']], self::SUBJECT));
	}//end testAnUnknownRoleHoldsForNobody()
}//end class
