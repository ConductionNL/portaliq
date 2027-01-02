<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\ClientTeamAccounts;
use OCA\Portaliq\Service\ClientTeamRules;
use OCA\Portaliq\Service\ClientTeamService;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalSessionRevoker;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the client team role change.
 */
class ClientTeamServiceTest extends TestCase {
	private PortalAccountService&MockObject $accounts;

	private ClientTeamAccounts&MockObject $roster;

	private AuditTrailService&MockObject $audit;

	private PortalSessionRevoker&MockObject $sessions;

	private ClientTeamService $service;

	protected function setUp(): void {
		$this->accounts = $this->createMock(PortalAccountService::class);
		$this->roster   = $this->createMock(ClientTeamAccounts::class);
		$this->audit    = $this->createMock(AuditTrailService::class);
		$this->sessions = $this->createMock(PortalSessionRevoker::class);
		$this->service  = new ClientTeamService(new ClientTeamRules(), $this->accounts, $this->roster, $this->audit, $this->sessions);
	}

	private function admin(string $ref = 'a1'): array {
		return ['subjectRef' => $ref, 'clientOrganisation' => 'zuiddrecht', 'clientRole' => 'administrator'];
	}

	private function member(string $ref = 'm1'): array {
		return ['subjectRef' => $ref, 'clientOrganisation' => 'zuiddrecht', 'clientRole' => 'member'];
	}

	public function testAMemberMayNotChangeRoles(): void {
		$this->roster->expects($this->never())->method('setRole');
		$result = $this->service->changeRole($this->member(), 'zuiddrecht', [$this->admin(), $this->member()], 'a1', 'member');
		$this->assertSame(ClientTeamService::FORBIDDEN, $result);
	}

	public function testUnknownPersonIsNotFound(): void {
		$result = $this->service->changeRole($this->admin(), 'zuiddrecht', [$this->admin()], 'zzz', 'member');
		$this->assertSame(ClientTeamService::NOT_FOUND, $result);
	}

	public function testTheLastAdministratorCannotBeDemoted(): void {
		$this->roster->expects($this->never())->method('setRole');
		$result = $this->service->changeRole($this->admin(), 'zuiddrecht', [$this->admin(), $this->member()], 'a1', 'member');
		$this->assertSame(ClientTeamService::LAST_ADMINISTRATOR, $result);
	}

	public function testPromotionWritesAndAudits(): void {
		$this->roster->expects($this->once())->method('setRole')->willReturn(true);
		$this->audit->expects($this->once())->method('record');
		$result = $this->service->changeRole($this->admin(), 'zuiddrecht', [$this->admin(), $this->member()], 'm1', 'administrator');
		$this->assertSame(ClientTeamService::CHANGED, $result);
	}

	public function testAFailedWriteIsNotAudited(): void {
		$this->roster->method('setRole')->willReturn(false);
		$this->audit->expects($this->never())->method('record');
		$result = $this->service->changeRole($this->admin(), 'zuiddrecht', [$this->admin(), $this->member()], 'm1', 'administrator');
		$this->assertSame(ClientTeamService::FAILED, $result);
	}

	public function testAMemberMayNotInvite(): void {
		$this->assertSame(ClientTeamService::FORBIDDEN, $this->service->mayInvite($this->member(), 'zuiddrecht', 1, 5));
	}

	public function testNoFreeSeatRefusesTheInvitation(): void {
		$this->assertSame(ClientTeamService::NO_SEAT, $this->service->mayInvite($this->admin(), 'zuiddrecht', 5, 5));
		$this->assertSame(ClientTeamService::NO_SEAT, $this->service->mayInvite($this->admin(), 'zuiddrecht', 0, 0));
	}

	public function testAFreeSeatAllowsTheInvitation(): void {
		$this->assertSame(ClientTeamService::MAY_INVITE, $this->service->mayInvite($this->admin(), 'zuiddrecht', 1, 5));
	}

	public function testWithdrawingEndsTheSessionsAndAudits(): void {
		$this->accounts->expects($this->once())->method('withdraw')->willReturn(true);
		$this->sessions->expects($this->once())->method('revokeAll')->with('conduction', 'a1', 'm1');
		$this->audit->expects($this->once())->method('record');
		$result = $this->service->withdraw($this->admin(), 'zuiddrecht', [$this->admin(), $this->member()], 'm1', 'conduction');
		$this->assertSame(ClientTeamService::CHANGED, $result);
	}

	public function testTheLastAdministratorCannotWithdrawThemself(): void {
		$this->accounts->expects($this->never())->method('withdraw');
		$this->sessions->expects($this->never())->method('revokeAll');
		$result = $this->service->withdraw($this->admin(), 'zuiddrecht', [$this->admin(), $this->member()], 'a1', 'conduction');
		$this->assertSame(ClientTeamService::LAST_ADMINISTRATOR, $result);
	}

	public function testAnAdministratorMayLeaveWhenAnotherStays(): void {
		$this->accounts->method('withdraw')->willReturn(true);
		$result = $this->service->withdraw($this->admin(), 'zuiddrecht', [$this->admin(), $this->admin('a2')], 'a1', 'conduction');
		$this->assertSame(ClientTeamService::CHANGED, $result);
	}

	public function testAMemberMayNotWithdrawAnyone(): void {
		$this->accounts->expects($this->never())->method('withdraw');
		$result = $this->service->withdraw($this->member(), 'zuiddrecht', [$this->admin(), $this->member()], 'a1', 'conduction');
		$this->assertSame(ClientTeamService::FORBIDDEN, $result);
	}

	public function testAFailedWithdrawalKeepsTheSessions(): void {
		$this->accounts->method('withdraw')->willReturn(false);
		$this->sessions->expects($this->never())->method('revokeAll');
		$this->audit->expects($this->never())->method('record');
		$result = $this->service->withdraw($this->admin(), 'zuiddrecht', [$this->admin(), $this->member()], 'm1', 'conduction');
		$this->assertSame(ClientTeamService::FAILED, $result);
	}

	public function testAnInvitationProvisionsAWaitingAccountAndAudits(): void {
		$this->roster->expects($this->once())->method('invite')->willReturn('n1');
		$this->audit->expects($this->once())->method('record');
		$r = $this->service->invite($this->admin(), ['organisation' => 'zuiddrecht', 'tenant' => 'conduction', 'email' => 'x@example.org', 'role' => 'member', 'seatsInUse' => 1, 'seatLimit' => 3]);
		$this->assertSame(['result' => ClientTeamService::INVITED, 'subjectRef' => 'n1'], $r);
	}

	public function testWithdrawingSomeoneOutsideTheTeamIsNotFoundAndEndsNothing(): void {
		$this->audit->expects($this->never())->method('record');
		$result = $this->service->withdraw($this->admin(), 'zuiddrecht', [$this->admin(), $this->member()], 'zzz', 'conduction');
		$this->assertSame(ClientTeamService::NOT_FOUND, $result);
	}

	public function testTheAuditNamesTheRoleTheInvitedColleagueGets(): void {
		$details = [];
		$this->roster->method('invite')->willReturn('n1');
		$this->audit->method('record')->willReturnCallback(function (string $verb, array $fact) use (&$details): void {
			$details[] = $fact['detail'] ?? [];
		});

		$this->service->invite($this->admin(), ['organisation' => 'zuiddrecht', 'tenant' => 'conduction', 'email' => 'x@example.org', 'role' => 'administrator', 'seatsInUse' => 1, 'seatLimit' => 3]);
		$this->service->invite($this->admin(), ['organisation' => 'zuiddrecht', 'tenant' => 'conduction', 'email' => 'y@example.org', 'role' => 'whatever', 'seatsInUse' => 1, 'seatLimit' => 3]);

		$this->assertSame('administrator', $details[0]['clientRole.to']);
		$this->assertSame('member', $details[1]['clientRole.to'], 'anything but administrator is a member');
	}

	public function testNoSeatLeftProvisionsNothing(): void {
		$this->roster->expects($this->never())->method('invite');
		$r = $this->service->invite($this->admin(), ['organisation' => 'zuiddrecht', 'tenant' => 'conduction', 'email' => 'x@example.org', 'role' => 'member', 'seatsInUse' => 3, 'seatLimit' => 3]);
		$this->assertSame(ClientTeamService::NO_SEAT, $r['result']);
	}

	public function testAMemberMayNotProvisionAnInvitation(): void {
		$this->roster->expects($this->never())->method('invite');
		$r = $this->service->invite($this->member(), ['organisation' => 'zuiddrecht', 'tenant' => 'conduction', 'email' => 'x@example.org', 'role' => 'member', 'seatsInUse' => 1, 'seatLimit' => 3]);
		$this->assertSame(ClientTeamService::FORBIDDEN, $r['result']);
	}

	public function testAFailedProvisionIsNotAudited(): void {
		$this->roster->method('invite')->willReturn(null);
		$this->audit->expects($this->never())->method('record');
		$r = $this->service->invite($this->admin(), ['organisation' => 'zuiddrecht', 'tenant' => 'conduction', 'email' => 'x@example.org', 'role' => 'member', 'seatsInUse' => 1, 'seatLimit' => 3]);
		$this->assertSame(ClientTeamService::FAILED, $r['result']);
	}
}
