<?php

/**
 * Environment Users Actions Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-manages-licences-roles-storage-and-groups-req-cou-008
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\ClientTeamRules;
use OCA\Portaliq\Service\EnvironmentUsersActions;
use OCA\Portaliq\Service\EnvironmentUsersBroker;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Licence revoke and guest invite: the administrator gate first, the broker write, the audit entry.
 */
class EnvironmentUsersActionsTest extends TestCase {
	private const ADMIN = ['subjectRef' => 'sanne', 'clientOrganisation' => 'noorderwaard', 'clientRole' => 'administrator'];

	private const MEMBER = ['subjectRef' => 'piet', 'clientOrganisation' => 'noorderwaard', 'clientRole' => 'member'];

	private EnvironmentUsersBroker&MockObject $broker;

	private AuditTrailService&MockObject $audit;

	private EnvironmentUsersActions $actions;

	protected function setUp(): void {
		$this->broker  = $this->createMock(EnvironmentUsersBroker::class);
		$this->audit   = $this->createMock(AuditTrailService::class);
		$this->actions = new EnvironmentUsersActions(rules: new ClientTeamRules(), broker: $this->broker, audit: $this->audit);
	}

	public function testRevokingSevenInactiveLicencesKeepsFilesAndSaysWhatNextMonthCounts(): void {
		$ids = ['u1', 'u2', 'u3', 'u4', 'u5', 'u6', 'u7'];
		$this->broker->expects($this->exactly(7))->method('write')
			->with('noorderwaard', $this->stringStartsWith('/users/u'), ['licensed' => false, 'keepFiles' => true])
			->willReturn(true);
		$this->audit->expects($this->exactly(7))->method('record');

		$result = $this->actions->revokeLicences(self::ADMIN, 'noorderwaard', 'noorderwaard', $ids, 412);

		$this->assertSame(['result' => 'done', 'revoked' => $ids, 'nextMonth' => 405], $result);
	}

	public function testAMemberMayNotRevoke(): void {
		$this->broker->expects($this->never())->method('write');
		$this->audit->expects($this->never())->method('record');

		$result = $this->actions->revokeLicences(self::MEMBER, 'noorderwaard', 'noorderwaard', ['u1'], 412);

		$this->assertSame('forbidden', $result['result']);
		$this->assertSame(412, $result['nextMonth']);
	}

	public function testAnAdministratorOfAnotherOrganisationMayNotRevoke(): void {
		$this->broker->expects($this->never())->method('write');

		$this->assertSame('forbidden', $this->actions->revokeLicences(self::ADMIN, 'westerbrug', 'westerbrug', ['u1'], 10)['result']);
	}

	public function testARevokeTheBrokerRefusedIsNotCountedOrAudited(): void {
		$this->broker->method('write')->willReturnOnConsecutiveCalls(true, false);
		$this->audit->expects($this->once())->method('record');

		$result = $this->actions->revokeLicences(self::ADMIN, 'noorderwaard', 'noorderwaard', ['u1', 'u2'], 412);

		$this->assertSame(['result' => 'failed', 'revoked' => ['u1'], 'nextMonth' => 411], $result);
	}

	public function testAGuestFromAnotherMunicipalityIsInvitedWithASecondStep(): void {
		$this->broker->expects($this->once())->method('write')
			->with('noorderwaard', '/guests', ['email' => 'k.mulder@westerbrug.nl', 'displayName' => 'Kees Mulder', 'secondFactor' => true])
			->willReturn(true);
		$this->audit->expects($this->once())->method('record')
			->with($this->anything(), 'sanne', 'noorderwaard', 'portaliq', 'environmentUser', 'k.mulder@westerbrug.nl');

		$this->assertSame('done', $this->actions->inviteGuest(self::ADMIN, 'noorderwaard', 'noorderwaard', 'k.mulder@westerbrug.nl', ' Kees Mulder '));
	}

	public function testAGuestInviteNeedsAnAdministratorAndAnAddress(): void {
		$this->broker->expects($this->never())->method('write');

		$this->assertSame('forbidden', $this->actions->inviteGuest(self::MEMBER, 'noorderwaard', 'noorderwaard', 'k@westerbrug.nl', 'Kees'));
		$this->assertSame('invalid', $this->actions->inviteGuest(self::ADMIN, 'noorderwaard', 'noorderwaard', 'not-an-address', 'Kees'));
	}

	public function testAGuestInviteTheBrokerCannotCarryIsNotAudited(): void {
		$this->broker->method('write')->willReturn(false);
		$this->audit->expects($this->never())->method('record');

		$this->assertSame('failed', $this->actions->inviteGuest(self::ADMIN, 'noorderwaard', 'noorderwaard', 'k@westerbrug.nl', 'Kees'));
	}

	public function testOnlyAnAdministratorOfTheOrganisationMayManage(): void {
		$this->assertTrue($this->actions->mayManage(self::ADMIN, 'noorderwaard'));
		$this->assertFalse($this->actions->mayManage(self::MEMBER, 'noorderwaard'));
		$this->assertFalse($this->actions->mayManage(self::ADMIN, 'westerbrug'));
	}
}
