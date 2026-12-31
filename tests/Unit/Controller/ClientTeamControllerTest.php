<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ClientTeamController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIdentityMailerInterface;
use OCA\Portaliq\Kernel\Contracts\WaitingAccountInvitationInterface;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\ClientSubscriptionSeats;
use OCA\Portaliq\Service\ClientTeamInviteMail;
use OCA\Portaliq\Service\ClientTeamRules;
use OCA\Portaliq\Service\ClientTeamService;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\ClientTeamAccounts;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalSessionRevoker;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\IAppConfig;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The client team role change over HTTP (REQ-COU-004).
 */
class ClientTeamControllerTest extends TestCase {
	private BearerSessionResolverInterface&MockObject $session;

	private PortalAccountService&MockObject $accounts;

	private ClientTeamAccounts&MockObject $roster;

	private AuditTrailService&MockObject $audit;

	private WaitingAccountInvitationInterface&MockObject $invitations;

	private PortalIdentityMailerInterface&MockObject $mailer;

	private IAppConfig&MockObject $config;

	private ScopedCollectionReaderInterface&MockObject $subscriptions;

	private ClientTeamController $controller;

	protected function setUp(): void {
		$this->session  = $this->createMock(BearerSessionResolverInterface::class);
		$this->accounts = $this->createMock(PortalAccountService::class);
		$this->roster   = $this->createMock(ClientTeamAccounts::class);
		$this->audit    = $this->createMock(AuditTrailService::class);
		$this->invitations = $this->createMock(WaitingAccountInvitationInterface::class);
		$this->mailer      = $this->createMock(PortalIdentityMailerInterface::class);
		$this->config      = $this->createMock(IAppConfig::class);
		$this->subscriptions = $this->createMock(ScopedCollectionReaderInterface::class);
		$request        = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$this->controller = new ClientTeamController(
			$request,
			$this->session,
			$this->accounts,
			$this->roster,
			new ClientTeamService(new ClientTeamRules(), $this->accounts, $this->roster, $this->audit, $this->createMock(PortalSessionRevoker::class)),
			new ClientTeamInviteMail($this->invitations, $this->mailer, $this->config, new ClientSubscriptionSeats($this->subscriptions))
		);
	}

	private function account(string $ref, string $role): array {
		return ['subjectRef' => $ref, 'clientOrganisation' => 'zuiddrecht', 'clientRole' => $role, 'status' => 'active'];
	}

	private function signedInAs(array $actor, array $team): void {
		$this->session->method('resolveFromBearer')->willReturn(['subjectRef' => $actor['subjectRef'], 'organisation' => 'conduction']);
		$this->accounts->method('findBySubjectRef')->willReturn($actor);
		$this->roster->expects($this->once())->method('team')->with('zuiddrecht', 'conduction')->willReturn($team);
	}

	public function testNoBearerIsUnauthorised(): void {
		$this->session->method('resolveFromBearer')->willReturn(null);
		$this->roster->expects($this->never())->method('setRole');
		$this->assertSame(401, $this->controller->changeRole('m1', 'administrator')->getStatus());
	}

	public function testAnAdministratorPromotesAMember(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin, $this->account('m1', 'member')]);
		$this->roster->expects($this->once())->method('setRole')->willReturn(true);
		$this->audit->expects($this->once())->method('record');
		$response = $this->controller->changeRole('m1', 'administrator');
		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['result' => ClientTeamService::CHANGED], $response->getData());
	}

	public function testAMemberIsRefused(): void {
		$member = $this->account('m1', 'member');
		$this->signedInAs($member, [$this->account('a1', 'administrator'), $member]);
		$this->roster->expects($this->never())->method('setRole');
		$this->assertSame(403, $this->controller->changeRole('a1', 'member')->getStatus());
	}

	public function testTheLastAdministratorIsAConflict(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin, $this->account('m1', 'member')]);
		$this->assertSame(409, $this->controller->changeRole('a1', 'member')->getStatus());
	}

	public function testSomeoneOutsideTheTeamIsNotFound(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin]);
		$this->assertSame(404, $this->controller->changeRole('elsewhere', 'member')->getStatus());
	}

	public function testTheTeamIsTheActiveAccountsOfTheClientOrganisation(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->once())->method('readCollection')->willReturn([
			$this->account('a1', 'administrator'),
			['subjectRef' => 'p1', 'clientOrganisation' => 'zuiddrecht', 'status' => 'pending'],
			['subjectRef' => 'v1', 'clientOrganisation' => 'zuiddrecht', 'status' => 'void'],
			['subjectRef' => 'x1', 'clientOrganisation' => 'elsewhere', 'status' => 'active'],
			['subjectRef' => 'n1', 'clientOrganisation' => 'zuiddrecht'],
		]);
		$team = (new PortalAccountLookup(reader: $reader))->byClientOrganisation('zuiddrecht', 'conduction');
		$this->assertSame(['a1', 'n1'], array_column($team, 'subjectRef'));
		$this->assertSame([], (new PortalAccountLookup(reader: $reader))->byClientOrganisation('', 'conduction'));
	}

	public function testTheTeamReaderReportsTheSeatLimitAndOpenInvitations(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin, $this->account('m1', 'member')]);
		$this->roster->method('openInvitations')->willReturn(1);
		$this->config->method('getValueInt')->willReturnCallback(static fn (string $app, string $key, int $default): int => $key === 'clientSeatLimit.zuiddrecht' ? 5 : $default);
		$response = $this->controller->list();
		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['inUse' => 3, 'invited' => 1, 'limit' => 5], $response->getData()['seats']);
	}

	public function testTheSeatLimitComesFromTheClientsActiveSubscription(): void {
		$admin = $this->account('a1', 'administrator');
		$team  = [$admin, $this->account('m1', 'member'), $this->account('m2', 'member'), $this->account('m3', 'member'), $this->account('m4', 'member'), $this->account('m5', 'member')];
		$this->signedInAs($admin, $team);
		$this->roster->method('openInvitations')->willReturn(0);
		$this->config->method('getValueInt')->willReturn(2);
		$this->subscriptions->method('readCollection')->willReturn(
			[
				['status' => 'active', 'contractedSeats' => 10],
				['status' => 'ended', 'contractedSeats' => 99],
			]
		);
		$response = $this->controller->list();
		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['inUse' => 6, 'invited' => 0, 'limit' => 10], $response->getData()['seats']);
	}

	public function testWhenEverySeatOfTheSubscriptionIsTakenNobodyIsInvited(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin, $this->account('m1', 'member')]);
		$this->roster->method('openInvitations')->willReturn(0);
		$this->config->method('getValueInt')->willReturn(50);
		$this->subscriptions->method('readCollection')->willReturn([['status' => 'active', 'contractedSeats' => 2]]);
		$this->roster->expects($this->never())->method('invite');
		$this->invitations->expects($this->never())->method('issue');
		$this->assertSame(409, $this->controller->invite('x@example.org', 'member')->getStatus());
	}

	public function testASubscriptionThatNamesNoSeatsLeavesTheSettingInForce(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin]);
		$this->roster->method('openInvitations')->willReturn(0);
		$this->config->method('getValueInt')->willReturnCallback(static fn (string $app, string $key, int $default): int => $key === 'clientSeatLimit.zuiddrecht' ? 7 : $default);
		$this->subscriptions->method('readCollection')->willReturn([['status' => 'active', 'contractedSeats' => null]]);
		$this->assertSame(7, $this->controller->list()->getData()['seats']['limit']);
	}

	public function testWhenNothingNamesASeatLimitTheTeamReaderReportsItUnknown(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin]);
		$this->roster->method('openInvitations')->willReturn(0);
		$this->config->method('getValueInt')->willReturnCallback(static fn (string $app, string $key, int $default): int => $default);
		$this->subscriptions->method('readCollection')->willReturn([]);
		$this->assertSame(['inUse' => 1, 'invited' => 0, 'limit' => null], $this->controller->list()->getData()['seats']);
	}

	public function testAMemberCannotReadTheTeam(): void {
		$member = $this->account('m1', 'member');
		$this->signedInAs($member, [$this->account('a1', 'administrator'), $member]);
		$this->assertSame(403, $this->controller->list()->getStatus());
	}

	public function testAnAdministratorWithdrawsAMember(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin, $this->account('m1', 'member')]);
		$this->accounts->expects($this->once())->method('withdraw')->willReturn(true);
		$this->assertSame(200, $this->controller->withdraw('m1')->getStatus());
	}

	public function testTheLastAdministratorCannotWithdrawThemself(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin]);
		$this->accounts->expects($this->never())->method('withdraw');
		$this->assertSame(409, $this->controller->withdraw('a1')->getStatus());
	}

	public function testWithdrawWithoutABearerIsUnauthorised(): void {
		$this->session->method('resolveFromBearer')->willReturn(null);
		$this->assertSame(401, $this->controller->withdraw('m1')->getStatus());
	}

	public function testListAndInviteWithoutABearerAreUnauthorised(): void {
		$this->session->method('resolveFromBearer')->willReturn(null);

		$list   = $this->controller->list();
		$invite = $this->controller->invite('new@example.org', 'member');

		$this->assertSame([401, ['authenticated' => false]], [$list->getStatus(), $list->getData()]);
		$this->assertSame([401, ['authenticated' => false]], [$invite->getStatus(), $invite->getData()]);
	}//end testListAndInviteWithoutABearerAreUnauthorised()

	public function testASessionWhoseAccountIsGoneIsForbidden(): void {
		$this->session->method('resolveFromBearer')->willReturn(['subjectRef' => 'ghost', 'organisation' => 'conduction']);
		$this->accounts->method('findBySubjectRef')->willReturn(null);
		$this->roster->expects($this->never())->method('team');

		$this->assertSame(403, $this->controller->list()->getStatus());
		$this->assertSame(403, $this->controller->invite('new@example.org', 'member')->getStatus());
		$this->assertSame(403, $this->controller->withdraw('m1')->getStatus());
	}//end testASessionWhoseAccountIsGoneIsForbidden()

	public function testAnAdministratorInvitesAColleagueAndTheSecretIsMailed(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin]);
		$this->roster->method('openInvitations')->willReturn(0);
		$this->config->method('getValueInt')->willReturn(3);
		$this->roster->expects($this->once())->method('invite')->willReturn('n1');
		$this->invitations->expects($this->once())->method('issue')->willReturn(['token' => 't', 'email' => 'x@example.org', 'organisation' => 'conduction', 'expiresAt' => 'later']);
		$this->mailer->expects($this->once())->method('send')->willReturn(true);
		$response = $this->controller->invite('x@example.org', 'member');
		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['result' => ClientTeamService::INVITED], $response->getData());
	}

	public function testWithoutASeatLimitNobodyIsInvited(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin]);
		$this->roster->method('openInvitations')->willReturn(0);
		$this->config->method('getValueInt')->willReturnCallback(static fn (string $app, string $key, int $default): int => $default === -1 ? -1 : 0);
		$this->roster->expects($this->never())->method('invite');
		$this->assertSame(409, $this->controller->invite('x@example.org', 'member')->getStatus());
	}

	public function testAnInvalidAddressIsRefusedBeforeAnything(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin]);
		$this->roster->expects($this->never())->method('invite');
		$this->assertSame(400, $this->controller->invite('not-an-address', 'member')->getStatus());
	}

	public function testAMailThatDoesNotLeaveIsAServiceError(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin]);
		$this->roster->method('openInvitations')->willReturn(0);
		$this->config->method('getValueInt')->willReturn(3);
		$this->roster->method('invite')->willReturn('n1');
		$this->invitations->method('issue')->willReturn(['token' => 't', 'email' => 'x@example.org', 'organisation' => 'conduction', 'expiresAt' => 'later']);
		$this->mailer->method('send')->willReturn(false);
		$this->assertSame(503, $this->controller->invite('x@example.org', 'member')->getStatus());
	}
}
