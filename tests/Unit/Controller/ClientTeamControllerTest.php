<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ClientTeamController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\ClientTeamRules;
use OCA\Portaliq\Service\ClientTeamService;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalSessionRevoker;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The client team role change over HTTP (REQ-COU-004).
 */
class ClientTeamControllerTest extends TestCase {
	private BearerSessionResolverInterface&MockObject $session;

	private PortalAccountService&MockObject $accounts;

	private AuditTrailService&MockObject $audit;

	private ClientTeamController $controller;

	protected function setUp(): void {
		$this->session  = $this->createMock(BearerSessionResolverInterface::class);
		$this->accounts = $this->createMock(PortalAccountService::class);
		$this->audit    = $this->createMock(AuditTrailService::class);
		$request        = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$this->controller = new ClientTeamController(
			$request,
			$this->session,
			$this->accounts,
			new ClientTeamService(new ClientTeamRules(), $this->accounts, $this->audit, $this->createMock(PortalSessionRevoker::class))
		);
	}

	private function account(string $ref, string $role): array {
		return ['subjectRef' => $ref, 'clientOrganisation' => 'zuiddrecht', 'clientRole' => $role, 'status' => 'active'];
	}

	private function signedInAs(array $actor, array $team): void {
		$this->session->method('resolveFromBearer')->willReturn(['subjectRef' => $actor['subjectRef'], 'organisation' => 'conduction']);
		$this->accounts->method('findBySubjectRef')->willReturn($actor);
		$this->accounts->expects($this->once())->method('clientTeam')->with('zuiddrecht', 'conduction')->willReturn($team);
	}

	public function testNoBearerIsUnauthorised(): void {
		$this->session->method('resolveFromBearer')->willReturn(null);
		$this->accounts->expects($this->never())->method('setClientRole');
		$this->assertSame(401, $this->controller->changeRole('m1', 'administrator')->getStatus());
	}

	public function testAnAdministratorPromotesAMember(): void {
		$admin = $this->account('a1', 'administrator');
		$this->signedInAs($admin, [$admin, $this->account('m1', 'member')]);
		$this->accounts->expects($this->once())->method('setClientRole')->willReturn(true);
		$this->audit->expects($this->once())->method('record');
		$response = $this->controller->changeRole('m1', 'administrator');
		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['result' => ClientTeamService::CHANGED], $response->getData());
	}

	public function testAMemberIsRefused(): void {
		$member = $this->account('m1', 'member');
		$this->signedInAs($member, [$this->account('a1', 'administrator'), $member]);
		$this->accounts->expects($this->never())->method('setClientRole');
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
}
