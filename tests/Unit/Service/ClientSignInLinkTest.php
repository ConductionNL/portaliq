<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\ClientSignInLink;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\ClientSignInLink
 */
class ClientSignInLinkTest extends TestCase {

	public function testTheConfiguredProviderDomainAndDateAreRead(): void {
		$overrides = ['clientSignIn' => ['zuiddrecht' => ['provider' => 'Entra ID', 'domain' => ' Zuiddrecht.NL ', 'since' => '2024-05-02']]];

		$this->assertSame(
			['configured' => true, 'provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02'],
			(new ClientSignInLink())->for(overrides: $overrides, clientOrganisation: 'zuiddrecht')
		);
	}

	public function testAnOrganisationWithoutAnEntryIsNotConfigured(): void {
		$overrides = ['clientSignIn' => ['zuiddrecht' => ['provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02']]];

		$this->assertFalse((new ClientSignInLink())->for(overrides: $overrides, clientOrganisation: 'noorderwaard')['configured']);
	}

	public function testAnEntryWithoutAProviderIsNotConfigured(): void {
		$overrides = ['clientSignIn' => ['zuiddrecht' => ['provider' => '  ', 'domain' => 'zuiddrecht.nl']]];

		$link = (new ClientSignInLink())->for(overrides: $overrides, clientOrganisation: 'zuiddrecht');

		$this->assertFalse($link['configured']);
		$this->assertSame('', $link['domain']);
	}

	public function testNoOverrideOrNoOrganisationIsNotConfigured(): void {
		$this->assertFalse((new ClientSignInLink())->for(overrides: [], clientOrganisation: 'zuiddrecht')['configured']);
		$this->assertFalse((new ClientSignInLink())->for(overrides: ['clientSignIn' => 'x'], clientOrganisation: 'zuiddrecht')['configured']);
		$this->assertFalse((new ClientSignInLink())->for(overrides: ['clientSignIn' => ['' => ['provider' => 'A']]], clientOrganisation: '')['configured']);
	}
}
