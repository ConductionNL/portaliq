<?php

/**
 * SessionSigningKey: the signer built from the dedicated signing secret.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Kernel\Support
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
 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#1.1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Kernel\Support;

use OCA\Portaliq\Kernel\Support\SessionSigningKey;
use OCA\Portaliq\Service\PortalJwtService;
use OCP\IAppConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The session signing key.
 */
class SessionSigningKeyTest extends TestCase {
	/**
	 * A key over the given configured secret.
	 *
	 * @param string $secret The `jwt_signing_secret` value.
	 *
	 * @return SessionSigningKey
	 */
	private function keyFor(string $secret): SessionSigningKey {
		$config = $this->createMock(originalClassName: IAppConfig::class);
		$config->method('getValueString')->willReturn($secret);

		return new SessionSigningKey(appConfig: $config);
	}//end keyFor()

	/**
	 * A secret of 16 characters or more gives a signer and a configured key.
	 *
	 * @return void
	 */
	public function testASecretOfSixteenCharactersIsConfigured(): void {
		$key = $this->keyFor(secret: str_repeat('s', 16));

		$this->assertTrue(condition: $key->isConfigured());
		$this->assertInstanceOf(expected: PortalJwtService::class, actual: $key->jwt());
	}//end testASecretOfSixteenCharactersIsConfigured()

	/**
	 * Secrets that are missing or too short leave the key unconfigured.
	 *
	 * @param string $secret The configured secret.
	 *
	 * @return void
	 */
	#[DataProvider('weakSecrets')]
	public function testAMissingOrShortSecretLeavesTheKeyUnconfigured(string $secret): void {
		$key = $this->keyFor(secret: $secret);

		$this->assertFalse(condition: $key->isConfigured());
		$this->assertNull(actual: $key->jwt());
	}//end testAMissingOrShortSecretLeavesTheKeyUnconfigured()

	/**
	 * Secrets that must not count.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function weakSecrets(): array {
		return ['not set' => [''], 'one short of the minimum' => [str_repeat('s', 15)]];
	}//end weakSecrets()

	/**
	 * The secret is read through IAppConfig from the portal app's own `jwt_signing_secret` value.
	 *
	 * @return void
	 */
	public function testTheSecretIsReadFromTheSigningSecretValue(): void {
		$config = $this->createMock(originalClassName: IAppConfig::class);
		$config->expects($this->once())->method('getValueString')->with('portaliq', 'jwt_signing_secret', '')->willReturn('');

		new SessionSigningKey(appConfig: $config);
	}//end testTheSecretIsReadFromTheSigningSecretValue()
}//end class
