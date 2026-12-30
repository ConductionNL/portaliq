<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Test
 * @package   OCA\Portaliq\Tests\Unit\Service
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use InvalidArgumentException;
use OCA\Portaliq\Service\ClientSignInEntry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A submitted client sign-in link is kept only when every field is valid.
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
class ClientSignInEntryTest extends TestCase {

	/**
	 * A valid link is trimmed and its domain lowercased.
	 *
	 * @return void
	 */
	public function testAValidLinkIsKept(): void {
		$entry = new ClientSignInEntry(input: ['clientOrganisation' => ' zuiddrecht ', 'provider' => ' Entra ID ', 'domain' => ' Zuiddrecht.NL ', 'since' => '2024-05-02']);

		$this->assertSame('zuiddrecht', $entry->clientOrganisation);
		$this->assertSame(['provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02'], $entry->link);
		$this->assertFalse($entry->removes());
	}//end testAValidLinkIsKept()

	/**
	 * An empty provider removes the link, whatever the other fields say.
	 *
	 * @return void
	 */
	public function testAnEmptyProviderRemoves(): void {
		$entry = new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => '  ', 'domain' => 'not a domain']);

		$this->assertTrue($entry->removes());
		$this->assertSame([], $entry->link);
	}//end testAnEmptyProviderRemoves()

	/**
	 * The refusals, each with the field it names.
	 *
	 * @return array<string, array{0: array<string, mixed>, 1: string}>
	 */
	public static function refusals(): array {
		return [
			'path in the client' => [['clientOrganisation' => '../etc', 'provider' => 'Entra ID'], 'invalid_client'],
			'no client' => [['provider' => 'Entra ID'], 'invalid_client'],
			'client as a list' => [['clientOrganisation' => ['x'], 'provider' => 'Entra ID'], 'invalid_client'],
			'markup in the provider' => [['clientOrganisation' => 'zuiddrecht', 'provider' => '<script>'], 'invalid_provider'],
			'long provider' => [['clientOrganisation' => 'zuiddrecht', 'provider' => str_repeat('a', 65)], 'invalid_provider'],
			'not a host name' => [['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => 'not a domain'], 'invalid_domain'],
			'impossible date' => [['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'since' => '2024-02-30'], 'invalid_since'],
			'date in words' => [['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'since' => '2 May 2024'], 'invalid_since'],
		];
	}//end refusals()

	/**
	 * Each invalid field is refused with its own code.
	 *
	 * @param array<string, mixed> $input The submitted fields.
	 * @param string               $code  The expected error code.
	 *
	 * @return void
	 */
	#[DataProvider('refusals')]
	public function testAnInvalidFieldIsRefused(array $input, string $code): void {
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage($code);
		new ClientSignInEntry(input: $input);
	}//end testAnInvalidFieldIsRefused()
}//end class
