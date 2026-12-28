<?php

/**
 * Environment Users Broker Test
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\EnvironmentUsersBroker;
use OCA\Portaliq\Service\EnvironmentUsersConsent;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IAppConfig;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The broker client against a fake broker: consent first, then the read or the "cannot be read" state.
 */
class EnvironmentUsersBrokerTest extends TestCase {
	/** @var array<string, mixed> */
	private array $settings = [];

	private IClient&MockObject $client;

	private EnvironmentUsersBroker $broker;

	protected function setUp(): void {
		$this->settings = [
			'environmentUsersBrokerUrl'   => 'https://broker.example.org/',
			'environmentUsersBrokerToken' => 'secret-token',
		];
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturnCallback(fn (string $app, string $key, string $default = '') => (string) ($this->settings[$key] ?? $default));
		$config->method('getValueInt')->willReturnCallback(fn (string $app, string $key, int $default = 0) => (int) ($this->settings[$key] ?? $default));
		$config->method('getValueBool')->willReturnCallback(fn (string $app, string $key, bool $default = false) => (bool) ($this->settings[$key] ?? $default));

		$this->client = $this->createMock(IClient::class);
		$clients      = $this->createMock(IClientService::class);
		$clients->method('newClient')->willReturn($this->client);

		$this->broker = new EnvironmentUsersBroker(
			consent: new EnvironmentUsersConsent(config: $config),
			config: $config,
			clientService: $clients,
			logger: $this->createMock(LoggerInterface::class),
		);
	}

	private function answer(int $status, string $body): IResponse {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($status);
		$response->method('getBody')->willReturn($body);
		return $response;
	}

	public function testNoConsentReadsNothingThroughTheBroker(): void {
		$this->client->expects($this->never())->method('get');

		$this->assertSame(['state' => 'no-consent', 'users' => []], $this->broker->users('noorderwaard', 'Burgerzaken'));
	}

	public function testConsentIsPerEnvironment(): void {
		$this->settings['environmentUsersConsent.westerbrug'] = true;
		$this->client->expects($this->never())->method('get');

		$this->assertSame('no-consent', $this->broker->users('noorderwaard')['state']);
	}

	public function testReadsTheUsersOfOneGroupWithTheBrokerToken(): void {
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$users = [['id' => 'sanne', 'status' => 'active'], ['id' => 'piet', 'status' => 'invited']];
		$this->client->expects($this->once())->method('get')
			->with(
				'https://broker.example.org/environments/noorderwaard/users?group=Burgerzaken',
				$this->callback(fn (array $o) => $o['headers']['Authorization'] === 'Bearer secret-token' && $o['timeout'] === 10)
			)
			->willReturn($this->answer(200, json_encode(['users' => $users])));

		$this->assertSame(['state' => 'read', 'users' => $users], $this->broker->users('noorderwaard', 'Burgerzaken'));
	}

	public function testABrokerThatDoesNotAnswerCannotBeRead(): void {
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->settings['environmentUsersBrokerTimeout']        = 3;
		$this->client->expects($this->once())->method('get')
			->with($this->anything(), $this->callback(fn (array $o) => $o['timeout'] === 3))
			->willThrowException(new RuntimeException('cURL error 28: timed out'));

		$this->assertSame(['state' => 'unavailable', 'users' => []], $this->broker->users('noorderwaard'));
	}

	public function testAnEnvironmentErrorIsNotAnEmptyList(): void {
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->method('get')->willReturn($this->answer(502, '{"users":[]}'));

		$this->assertSame('unavailable', $this->broker->users('noorderwaard')['state']);
	}

	public function testAnAnswerWithoutAUsersListCannotBeRead(): void {
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->method('get')->willReturn($this->answer(200, '{"error":"no such environment"}'));

		$this->assertSame('unavailable', $this->broker->users('noorderwaard')['state']);
	}

	public function testNoBrokerConfiguredCannotBeRead(): void {
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->settings['environmentUsersBrokerUrl']            = '';
		$this->client->expects($this->never())->method('get');

		$this->assertSame('unavailable', $this->broker->users('noorderwaard')['state']);
	}

	public function testWriteWithoutConsentSendsNothing(): void {
		$this->client->expects($this->never())->method('post');

		$this->assertFalse($this->broker->write('noorderwaard', '/guests', ['email' => 'k@westerbrug.nl']));
	}

	public function testWritePostsTheJsonBodyAndTrustsOnlyA2xx(): void {
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->expects($this->exactly(2))->method('post')
			->with('https://broker.example.org/environments/noorderwaard/guests', $this->callback(fn (array $o) => $o['json'] === ['email' => 'k@westerbrug.nl']))
			->willReturnOnConsecutiveCalls($this->answer(201, ''), $this->answer(409, ''));

		$this->assertTrue($this->broker->write('noorderwaard', '/guests', ['email' => 'k@westerbrug.nl']));
		$this->assertFalse($this->broker->write('noorderwaard', '/guests', ['email' => 'k@westerbrug.nl']));
	}

	public function testAWriteThatTimesOutFails(): void {
		$this->settings['environmentUsersConsent.noorderwaard'] = true;
		$this->client->method('post')->willThrowException(new RuntimeException('timed out'));

		$this->assertFalse($this->broker->write('noorderwaard', '/users/u1/licence', ['licensed' => false]));
	}
}
