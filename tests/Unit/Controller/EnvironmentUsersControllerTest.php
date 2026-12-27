<?php

/**
 * Environment Users Controller Test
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
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\EnvironmentUsersController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\ClientTeamRules;
use OCA\Portaliq\Service\EnvironmentUsersActions;
use OCA\Portaliq\Service\EnvironmentUsersBroker;
use OCA\Portaliq\Service\EnvironmentUsersConsent;
use OCA\Portaliq\Service\PortalAccountService;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IAppConfig;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The environment users page over HTTP against a fake broker (REQ-COU-007 to REQ-COU-011).
 */
class EnvironmentUsersControllerTest extends TestCase {
	/** @var array<string, mixed> */
	private array $settings = [];

	private BearerSessionResolverInterface&MockObject $session;

	private PortalAccountService&MockObject $accounts;

	private IClient&MockObject $client;

	private AuditTrailService&MockObject $audit;

	private EnvironmentUsersController $controller;

	protected function setUp(): void {
		$this->settings = [
			'environmentUsersBrokerUrl'          => 'https://broker.example.org',
			'clientEnvironment.noorderwaard'     => 'noorderwaard',
		];
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturnCallback(fn (string $app, string $key, string $default = '') => (string) ($this->settings[$key] ?? $default));
		$config->method('getValueInt')->willReturnCallback(fn (string $app, string $key, int $default = 0) => (int) ($this->settings[$key] ?? $default));
		$config->method('getValueBool')->willReturnCallback(fn (string $app, string $key, bool $default = false) => (bool) ($this->settings[$key] ?? $default));

		$this->client = $this->createMock(IClient::class);
		$clients      = $this->createMock(IClientService::class);
		$clients->method('newClient')->willReturn($this->client);

		$consent = new EnvironmentUsersConsent(config: $config);
		$broker  = new EnvironmentUsersBroker(consent: $consent, config: $config, clientService: $clients, logger: $this->createMock(LoggerInterface::class));

		$this->session  = $this->createMock(BearerSessionResolverInterface::class);
		$this->accounts = $this->createMock(PortalAccountService::class);
		$this->audit    = $this->createMock(AuditTrailService::class);
		$request        = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');

		$this->controller = new EnvironmentUsersController(
			$request,
			$this->session,
			$this->accounts,
			$consent,
			$broker,
			new EnvironmentUsersActions(rules: new ClientTeamRules(), broker: $broker, audit: $this->audit)
		);
	}

	private function signedInAs(string $role): void {
		$this->session->method('resolveFromBearer')->willReturn(['subjectRef' => 'sanne', 'organisation' => 'conduction']);
		$this->accounts->method('findBySubjectRef')->willReturn(['subjectRef' => 'sanne', 'clientOrganisation' => 'noorderwaard', 'clientRole' => $role]);
	}

	private function answer(int $status, string $body): IResponse {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($status);
		$response->method('getBody')->willReturn($body);
		return $response;
	}

	public function testNoBearerIsUnauthorised(): void {
		$this->session->method('resolveFromBearer')->willReturn(null);
		$this->client->expects($this->never())->method('get');

		$this->assertSame(401, $this->controller->list()->getStatus());
	}

	public function testAMemberReadsNothing(): void {
		$this->signedInAs('member');
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->expects($this->never())->method('get');

		$this->assertSame(403, $this->controller->list()->getStatus());
	}

	public function testFilterOnOneGroupShowsItsUsersAndCounts(): void {
		$this->signedInAs('administrator');
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$users = [
			['id' => 'a', 'status' => 'active', 'lastLogin' => time() - 86400],
			['id' => 'b', 'status' => 'active', 'lastLogin' => time() - 100 * 86400],
			['id' => 'c', 'status' => 'invited'],
		];
		$this->client->expects($this->once())->method('get')
			->with('https://broker.example.org/environments/noorderwaard/users?group=Burgerzaken', $this->anything())
			->willReturn($this->answer(200, json_encode(['users' => $users])));

		$response = $this->controller->list('Burgerzaken');

		$this->assertSame(200, $response->getStatus());
		$this->assertSame('read', $response->getData()['state']);
		$this->assertSame($users, $response->getData()['users']);
		$this->assertSame(['total' => 3, 'active' => 2, 'notSignedIn' => 1, 'invited' => 1], $response->getData()['counts']);
		$this->assertTrue($response->getData()['actions']);
	}

	public function testTheEnvironmentDoesNotAnswer(): void {
		$this->signedInAs('administrator');
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->method('get')->willThrowException(new RuntimeException('timed out'));

		$response = $this->controller->list();

		$this->assertSame(503, $response->getStatus());
		$this->assertSame(['state' => 'unavailable', 'users' => [], 'actions' => false], $response->getData());
	}

	public function testNoConsentReadsNoUserAndKeepsTheTicket(): void {
		$this->signedInAs('administrator');
		$this->client->expects($this->never())->method('get');

		$response = $this->controller->list();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame('no-consent', $response->getData()['state']);
		$this->assertSame([], $response->getData()['users']);
		$this->assertFalse($response->getData()['actions']);
	}

	public function testAClientWithoutAnEnvironmentReadsNoUser(): void {
		$this->signedInAs('administrator');
		unset($this->settings['clientEnvironment.noorderwaard']);
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->expects($this->never())->method('get');

		$this->assertSame('no-consent', $this->controller->list()->getData()['state']);
	}

	public function testRevokeTheLicencesOfInactiveUsers(): void {
		$this->signedInAs('administrator');
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->expects($this->exactly(7))->method('post')->willReturn($this->answer(204, ''));
		$this->audit->expects($this->exactly(7))->method('record');

		$response = $this->controller->revokeLicences(['u1', 'u2', 'u3', 'u4', 'u5', 'u6', 'u7', ''], 412);

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(405, $response->getData()['nextMonth']);
	}

	public function testAMemberMayNotRevoke(): void {
		$this->signedInAs('member');
		$this->client->expects($this->never())->method('post');

		$this->assertSame(403, $this->controller->revokeLicences(['u1'], 412)->getStatus());
	}

	public function testInviteAGuestFromAnotherMunicipality(): void {
		$this->signedInAs('administrator');
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->expects($this->once())->method('post')
			->with('https://broker.example.org/environments/noorderwaard/guests', $this->callback(fn (array $o) => $o['json']['secondFactor'] === true))
			->willReturn($this->answer(201, ''));

		$this->assertSame(['result' => 'done'], $this->controller->inviteGuest('k.mulder@westerbrug.nl', 'Kees Mulder')->getData());
	}

	public function testAGuestInviteWithoutConsentIsNotSent(): void {
		$this->signedInAs('administrator');
		$this->client->expects($this->never())->method('post');

		$this->assertSame(502, $this->controller->inviteGuest('k.mulder@westerbrug.nl', 'Kees Mulder')->getStatus());
	}
}
