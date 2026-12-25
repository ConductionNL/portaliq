<?php

/**
 * Tests for ClientOwnCardController (client-organisation-users REQ-COU-005).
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

use OCA\Portaliq\Controller\ClientOwnCardController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Identity\LinkedRecord;
use OCA\Portaliq\Service\PortalAccountService;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The own card reads the bearer's account and the contact its claims name.
 */
class ClientOwnCardControllerTest extends TestCase {

	private const PORTAL = ['clientLink' => ['app' => 'pipelinq', 'register' => 'pipelinq', 'contactSchema' => 'contact', 'emailField' => 'email', 'clientField' => 'client']];

	private BearerSessionResolverInterface&MockObject $session;

	private PortalAccountService&MockObject $accounts;

	private PortalResolverInterface&MockObject $portals;

	private LinkedRecord&MockObject $records;

	private ClientOwnCardController $controller;

	/**
	 * Build the controller over mocks.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->session  = $this->createMock(BearerSessionResolverInterface::class);
		$this->accounts = $this->createMock(PortalAccountService::class);
		$this->portals  = $this->createMock(PortalResolverInterface::class);
		$this->records  = $this->createMock(LinkedRecord::class);
		$request        = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer t');

		$this->controller = new ClientOwnCardController($request, $this->session, $this->accounts, $this->portals, $this->records);
	}//end setUp()

	/**
	 * The card carries the contact's job and phone, read through the portal's client link.
	 *
	 * @return void
	 */
	public function testTheCardReadsTheContactTheClaimsName(): void {
		$this->session->method('resolveFromBearer')->willReturn(['subjectRef' => 's-1']);
		$this->accounts->method('findBySubjectRef')->with('s-1')->willReturn(
			['displayName' => 'Fatima', 'email' => 'fatima@example.org', 'claims' => ['pipelinq' => ['contactId' => 'c-1']]]
		);
		$this->portals->method('resolve')->willReturn(self::PORTAL);
		$this->records->expects(self::once())->method('read')
			->with(['register' => 'pipelinq', 'schema' => 'contact', 'id' => 'c-1'])
			->willReturn(['role' => 'Beheerder', 'phone' => '0612345678']);

		$response = $this->controller->show();

		self::assertSame(200, $response->getStatus());
		self::assertSame(['Fatima', 'fatima@example.org', 'Beheerder', '0612345678'], array_column($response->getData()['fields'], 'value'));
		self::assertSame([true, true, true, true], array_column($response->getData()['fields'], 'readOnly'));
	}//end testTheCardReadsTheContactTheClaimsName()

	/**
	 * Without a client link or a contact claim no contact is read; job and phone stay empty.
	 *
	 * @return void
	 */
	public function testNoClientLinkReadsNoContact(): void {
		$this->session->method('resolveFromBearer')->willReturn(['subjectRef' => 's-1']);
		$this->accounts->method('findBySubjectRef')->willReturn(['displayName' => 'Sem', 'email' => 'sem@example.org']);
		$this->portals->method('resolve')->willReturnOnConsecutiveCalls(null, self::PORTAL);
		$this->records->expects(self::never())->method('read');

		self::assertSame(['Sem', 'sem@example.org', '', ''], array_column($this->controller->show()->getData()['fields'], 'value'));
		self::assertSame(['Sem', 'sem@example.org', '', ''], array_column($this->controller->show()->getData()['fields'], 'value'));
	}//end testNoClientLinkReadsNoContact()

	/**
	 * No session answers 401; a session without an account answers 404.
	 *
	 * @return void
	 */
	public function testNoSessionOrNoAccount(): void {
		$this->session->method('resolveFromBearer')->willReturnOnConsecutiveCalls(null, ['subjectRef' => 'gone']);
		$this->accounts->method('findBySubjectRef')->willReturn(null);

		self::assertSame(401, $this->controller->show()->getStatus());
		self::assertSame(404, $this->controller->show()->getStatus());
	}//end testNoSessionOrNoAccount()
}//end class
