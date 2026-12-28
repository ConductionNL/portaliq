<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ClientSignInController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Controller\ClientSignInController
 */
class ClientSignInControllerTest extends TestCase {
	private BearerSessionResolverInterface&MockObject $session;

	private PortalAccountService&MockObject $accounts;

	private PortalOrganisationConfigService&MockObject $orgConfig;

	private ClientSignInController $controller;

	protected function setUp(): void {
		$this->session   = $this->createMock(BearerSessionResolverInterface::class);
		$this->accounts  = $this->createMock(PortalAccountService::class);
		$this->orgConfig = $this->createMock(PortalOrganisationConfigService::class);
		$request         = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$this->controller = new ClientSignInController($request, $this->session, $this->accounts, $this->orgConfig);
	}

	private function signedInAs(string $role): void {
		$this->session->method('resolveFromBearer')->willReturn(['subjectRef' => 'f1', 'organisation' => 'conduction']);
		$this->accounts->method('findBySubjectRef')->willReturn(
			['subjectRef' => 'f1', 'clientOrganisation' => 'zuiddrecht', 'clientRole' => $role, 'status' => 'active']
		);
	}

	public function testNoBearerIsUnauthorised(): void {
		$this->session->method('resolveFromBearer')->willReturn(null);
		$this->orgConfig->expects($this->never())->method('presentationFor');

		$this->assertSame(401, $this->controller->show()->getStatus());
	}

	public function testAMemberIsRefusedAndTheOverrideIsNotRead(): void {
		$this->signedInAs('member');
		$this->orgConfig->expects($this->never())->method('presentationFor');

		$this->assertSame(403, $this->controller->show()->getStatus());
	}

	public function testTheAdministratorReadsTheProviderDomainAndDate(): void {
		$this->signedInAs('administrator');
		$this->orgConfig->expects($this->once())->method('presentationFor')->with('conduction')->willReturn(
			['uuid' => 'u1', 'overrides' => ['clientSignIn' => ['zuiddrecht' => ['provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02']]]]
		);

		$response = $this->controller->show();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(
			['configured' => true, 'provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02'],
			$response->getData()
		);
	}

	public function testAnOrganisationWithoutAProviderSignsInWithPortalAccounts(): void {
		$this->signedInAs('administrator');
		$this->orgConfig->method('presentationFor')->willReturn(['uuid' => 'u1', 'overrides' => []]);

		$this->assertFalse($this->controller->show()->getData()['configured']);
	}
}
