<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSitePortalWiring;
use PHPUnit\Framework\TestCase;

/**
 * The portal fields a reload never writes.
 *
 * @covers \OCA\Portaliq\Service\ExampleSite\ExampleSitePortalWiring
 *
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-never-writes-the-portals-instance-wiring
 */
class ExampleSitePortalWiringTest extends TestCase {
	public function testWithoutLeavesOutTheWiringAndKeepsThePresentation(): void {
		$portal = [
			'title'                    => 'Mijn',
			'organisation'             => 'org-1',
			'bindsDefaultOrganisation' => true,
			'domains'                  => ['mijn.example'],
			'clientLink'               => 'https://example',
			'authentication'           => [
				'modes'           => ['public'],
				'minTrust'        => 'low',
				'secondStepTrust' => 'substantial',
				'registration'    => ['residentGroup' => 'inwoners'],
				'signInPage'      => ['title' => 'Inloggen'],
				'modeLabels'      => ['nextcloud' => ['title' => 'Met je e-mailadres']],
				'translations'    => ['en' => ['signInPage' => ['title' => 'Sign in']]],
			],
		];

		$this->assertSame(
			[
				'title'          => 'Mijn',
				'authentication' => [
					'signInPage'   => ['title' => 'Inloggen'],
					'modeLabels'   => ['nextcloud' => ['title' => 'Met je e-mailadres']],
					'translations' => ['en' => ['signInPage' => ['title' => 'Sign in']]],
				],
			],
			(new ExampleSitePortalWiring())->without(portal: $portal)
		);
	}//end testWithoutLeavesOutTheWiringAndKeepsThePresentation()

	public function testAnAuthenticationOfOnlyWiringIsLeftOut(): void {
		$wiring = new ExampleSitePortalWiring();

		$this->assertSame(['title' => 'Mijn'], $wiring->without(portal: ['title' => 'Mijn', 'authentication' => ['modes' => ['public']]]));
		$this->assertSame(['authentication' => 'kapot'], $wiring->without(portal: ['authentication' => 'kapot']));
	}//end testAnAuthenticationOfOnlyWiringIsLeftOut()

	public function testRestoredPutsTheStoredWiringBack(): void {
		$stored = ['domains' => ['eigen.example'], 'authentication' => ['modes' => ['public'], 'signInPage' => ['title' => 'Oud']]];
		$row    = [
			'domains'        => ['nieuw.example'],
			'clientLink'     => 'https://nieuw.example',
			'title'          => 'Nieuw',
			'authentication' => ['modes' => ['public', 'digid'], 'minTrust' => 'high', 'signInPage' => ['title' => 'Nieuw']],
		];

		$this->assertSame(
			['title' => 'Nieuw', 'authentication' => ['signInPage' => ['title' => 'Nieuw'], 'modes' => ['public']], 'domains' => ['eigen.example']],
			(new ExampleSitePortalWiring())->restored(row: $row, stored: $stored)
		);
	}//end testRestoredPutsTheStoredWiringBack()

	public function testRestoredWithoutAStoredAuthenticationKeepsOnlyThePresentation(): void {
		$row = ['authentication' => ['modes' => ['digid'], 'modeLabels' => ['digid' => ['title' => 'DigiD']]]];

		$this->assertSame(
			['authentication' => ['modeLabels' => ['digid' => ['title' => 'DigiD']]]],
			(new ExampleSitePortalWiring())->restored(row: $row, stored: ['authentication' => 'kapot'])
		);
		$this->assertSame(['title' => 'Mijn'], (new ExampleSitePortalWiring())->restored(row: ['title' => 'Mijn'], stored: []));
	}//end testRestoredWithoutAStoredAuthenticationKeepsOnlyThePresentation()
}//end class
