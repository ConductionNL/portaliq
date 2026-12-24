<?php

/**
 * Tests for ClientOrganisationController.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ClientOrganisationController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Identity\ClientAccountAtPortal;
use OCA\Portaliq\Service\Identity\ClientOrganisationSwitch;
use OCA\Portaliq\Service\PortalAccountService;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The organisation switch over the bearer's own account.
 *
 * @covers \OCA\Portaliq\Controller\ClientOrganisationController
 * @uses   \OCA\Portaliq\Service\Identity\ClientAccountAtPortal
 */
class ClientOrganisationControllerTest extends TestCase {

	private const PORTAL = ['slug' => 'mijn-conduction'];

	private const ACCOUNT = ['id' => 'acc-1', 'subjectRef' => 's-1'];

	private const LIST = [['clientId' => 'client-a', 'organisationName' => 'Alpha', 'active' => true]];

	private BearerSessionResolverInterface&MockObject $session;

	private PortalAccountService&MockObject $accounts;

	private ClientOrganisationSwitch&MockObject $switch;

	private ClientOrganisationController $controller;

	/**
	 * Build the controller over mocks.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->session  = $this->createMock(BearerSessionResolverInterface::class);
		$this->accounts = $this->createMock(PortalAccountService::class);
		$this->switch   = $this->createMock(ClientOrganisationSwitch::class);
		$portals        = $this->createMock(PortalResolverInterface::class);
		$portals->method('resolve')->willReturn(self::PORTAL);
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer t');

		$this->controller = new ClientOrganisationController($request, $this->session, $this->accounts, $portals, $this->switch);
	}//end setUp()

	public function testListAnswersTheBearersOrganisations(): void {
		$this->signedIn();
		$this->switch->method('organisations')->with(new ClientAccountAtPortal(portal: self::PORTAL, account: self::ACCOUNT))->willReturn(self::LIST);

		$response = $this->controller->list();

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: ['organisations' => self::LIST], actual: $response->getData());
	}//end testListAnswersTheBearersOrganisations()

	public function testWithoutASessionOrAccountNothingIsListedOrChosen(): void {
		$this->session->method('resolveFromBearer')->willReturnOnConsecutiveCalls(null, ['subjectRef' => 's-9']);
		$this->accounts->method('findBySubjectRef')->willReturn(null);
		$this->switch->expects($this->never())->method('choose');

		$this->assertSame(expected: 401, actual: $this->controller->list()->getStatus());
		$this->assertSame(expected: 404, actual: $this->controller->choose(clientId: 'client-a')->getStatus());
	}//end testWithoutASessionOrAccountNothingIsListedOrChosen()

	public function testChooseSwitchesAndAnswersTheNewList(): void {
		$this->signedIn();
		$switched = ['id' => 'acc-1', 'claims' => ['pipelinq' => ['clientId' => 'client-b']]];
		$this->switch->expects($this->once())->method('choose')->with(new ClientAccountAtPortal(portal: self::PORTAL, account: self::ACCOUNT), 'client-b')->willReturn($switched);
		$this->switch->method('organisations')->with(new ClientAccountAtPortal(portal: self::PORTAL, account: $switched))->willReturn(self::LIST);

		$response = $this->controller->choose(clientId: ' client-b ');

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: ['organisations' => self::LIST], actual: $response->getData());
	}//end testChooseSwitchesAndAnswersTheNewList()

	public function testARefusedChoiceIsForbidden(): void {
		$this->signedIn();
		$this->switch->method('choose')->willReturn(null);

		$response = $this->controller->choose(clientId: 'client-x');

		$this->assertSame(expected: 403, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'not_your_organisation'], actual: $response->getData());
	}//end testARefusedChoiceIsForbidden()

	public function testAChoiceThatIsNotStoredIsAServerError(): void {
		$this->signedIn();
		$this->switch->method('choose')->willThrowException(new \RuntimeException('down'));

		$response = $this->controller->choose(clientId: 'client-b');

		$this->assertSame(expected: 500, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'not_stored'], actual: $response->getData());
	}//end testAChoiceThatIsNotStoredIsAServerError()

	/**
	 * The bearer resolves to s-1 and its account.
	 *
	 * @return void
	 */
	private function signedIn(): void {
		$this->session->method('resolveFromBearer')->willReturn(['subjectRef' => 's-1']);
		$this->accounts->method('findBySubjectRef')->with('s-1')->willReturn(self::ACCOUNT);
	}//end signedIn()
}//end class
