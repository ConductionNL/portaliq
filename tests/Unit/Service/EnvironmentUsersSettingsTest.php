<?php

/**
 * Environment Users Settings Test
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\EnvironmentUsersSettings;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

/**
 * The staff settings for environment users: read back without the token, validated before anything is stored.
 */
class EnvironmentUsersSettingsTest extends TestCase {
	/**
	 * The stored values, keyed by app config key.
	 *
	 * @var array<string, mixed>
	 */
	private array $store = [];

	/**
	 * The keys stored as sensitive.
	 *
	 * @var list<string>
	 */
	private array $sensitive = [];

	/**
	 * The settings over an app config backed by $this->store.
	 *
	 * @return EnvironmentUsersSettings
	 */
	private function settings(): EnvironmentUsersSettings {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getKeys')->willReturnCallback(fn (): array => array_keys($this->store));
		$config->method('getValueString')->willReturnCallback(fn (string $app, string $key, string $default = ''): string => (string) ($this->store[$key] ?? $default));
		$config->method('getValueInt')->willReturnCallback(fn (string $app, string $key, int $default = 0): int => (int) ($this->store[$key] ?? $default));
		$config->method('getValueBool')->willReturnCallback(fn (string $app, string $key, bool $default = false): bool => (bool) ($this->store[$key] ?? $default));
		$config->method('setValueString')->willReturnCallback(
			function (string $app, string $key, string $value, bool $lazy = false, bool $sensitive = false): bool {
				$this->store[$key] = $value;
				if ($sensitive === true) {
					$this->sensitive[] = $key;
				}

				return true;
			}
		);
		$config->method('setValueInt')->willReturnCallback(function (string $app, string $key, int $value): bool {
			$this->store[$key] = $value;
			return true;
		});
		$config->method('setValueBool')->willReturnCallback(function (string $app, string $key, bool $value): bool {
			$this->store[$key] = $value;
			return true;
		});
		$config->method('deleteKey')->willReturnCallback(function (string $app, string $key): void {
			unset($this->store[$key]);
		});

		return new EnvironmentUsersSettings(config: $config);
	}

	public function testReadsDefaultsWhenNothingIsStored(): void {
		$this->assertSame(
			['brokerUrl' => '', 'tokenSet' => false, 'timeout' => 10, 'environments' => [], 'clients' => []],
			$this->settings()->read()
		);
	}

	public function testReadNeverHandsBackTheToken(): void {
		$this->store = [
			'environmentUsersBrokerUrl'   => 'https://broker.example',
			'environmentUsersBrokerToken' => 'secret-token',
			'environmentUsersConsent.westerbrug'   => false,
			'environmentUsersConsent.noorderwaard' => true,
			'clientEnvironment.org-1'     => 'noorderwaard',
			'clientEnvironment.org-0'     => ' ',
			'unrelated'                   => 'x',
		];

		$read = $this->settings()->read();

		$this->assertTrue($read['tokenSet']);
		$this->assertStringNotContainsString('secret-token', json_encode($read));
		$this->assertSame(
			[['environment' => 'noorderwaard', 'consent' => true], ['environment' => 'westerbrug', 'consent' => false]],
			$read['environments']
		);
		$this->assertSame([['organisation' => 'org-1', 'environment' => 'noorderwaard']], $read['clients']);
	}

	public function testWritesEveryFieldAndTheTokenAsSensitive(): void {
		$settings = $this->settings();

		$refused = $settings->write([
			'brokerUrl'    => ' https://broker.example/api/ ',
			'token'        => 'new-token',
			'timeout'      => '15',
			'environments' => [['environment' => 'noorderwaard', 'consent' => true]],
			'clients'      => [['organisation' => 'org-1', 'environment' => 'noorderwaard']],
		]);

		$this->assertSame([], $refused);
		$this->assertSame('https://broker.example/api', $this->store['environmentUsersBrokerUrl']);
		$this->assertSame('new-token', $this->store['environmentUsersBrokerToken']);
		$this->assertSame(['environmentUsersBrokerToken'], $this->sensitive);
		$this->assertSame(15, $this->store['environmentUsersBrokerTimeout']);
		$this->assertTrue($this->store['environmentUsersConsent.noorderwaard']);
		$this->assertSame('noorderwaard', $this->store['clientEnvironment.org-1']);
	}

	public function testAnEmptyTokenKeepsTheStoredOneAndClearTokenRemovesIt(): void {
		$this->store = ['environmentUsersBrokerToken' => 'kept'];
		$settings    = $this->settings();

		$settings->write(['token' => '']);
		$this->assertSame('kept', $this->store['environmentUsersBrokerToken']);

		$settings->write(['clearToken' => true, 'token' => 'ignored']);
		$this->assertArrayNotHasKey('environmentUsersBrokerToken', $this->store);
	}

	public function testAClientWithAnEmptyEnvironmentLosesIt(): void {
		$this->store = ['clientEnvironment.org-1' => 'noorderwaard'];

		$this->settings()->write(['clients' => [['organisation' => 'org-1', 'environment' => '']]]);

		$this->assertArrayNotHasKey('clientEnvironment.org-1', $this->store);
	}

	/**
	 * @return array<string, array{0: array<string, mixed>, 1: list<string>}>
	 */
	public static function refusedProvider(): array {
		return [
			'not http'           => [['brokerUrl' => 'ftp://broker.example'], ['brokerUrl']],
			'no host'            => [['brokerUrl' => 'https://'], ['brokerUrl']],
			'timeout zero'       => [['timeout' => 0], ['timeout']],
			'timeout too long'   => [['timeout' => 61], ['timeout']],
			'timeout not number' => [['timeout' => '5s'], ['timeout']],
			'token not text'     => [['token' => ['x']], ['token']],
			'consent not bool'   => [['environments' => [['environment' => 'noorderwaard', 'consent' => 'yes']]], ['environments']],
			'environment name'   => [['environments' => [['environment' => '../etc', 'consent' => true]]], ['environments']],
			'client environment' => [['clients' => [['organisation' => 'org-1', 'environment' => 'a b']]], ['clients']],
			'clients not a list' => [['clients' => 'org-1'], ['clients']],
		];
	}

	/**
	 * @dataProvider refusedProvider
	 *
	 * @param array<string, mixed> $data     The sent fields.
	 * @param list<string>         $expected The refused fields.
	 */
	public function testAWrongValueIsRefusedAndNothingIsStored(array $data, array $expected): void {
		$data['brokerUrl'] ??= 'https://broker.example';

		$refused = $this->settings()->write($data);

		$this->assertSame($expected, $refused);
		$this->assertSame([], $this->store);
	}

	public function testAnEmptyAddressIsAccepted(): void {
		$this->store = ['environmentUsersBrokerUrl' => 'https://old.example'];

		$this->assertSame([], $this->settings()->write(['brokerUrl' => '']));
		$this->assertSame('', $this->store['environmentUsersBrokerUrl']);
	}
}
