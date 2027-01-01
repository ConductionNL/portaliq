<?php

/**
 * The overview of the business example (site mijn-kvk) names the signed-in
 * organisation: its resident menu opens with "Je bent ingelogd voor" and the
 * organisation's name is a fact the greeting and the company card read.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @spec openspec/specs/example-site/spec.md#scenario-the-overview-names-the-organisation
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * The shipped mijn-kvk portal, as the shell projects it for the page.
 */
class MijnKvkOverviewNamesOrganisationTest extends TestCase {

	/**
	 * Project the shipped portal the way the page receives it.
	 *
	 * @return array<string, mixed>
	 */
	private function projected(): array {
		$site = json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/sites/mijn-kvk.json'), true);
		$this->assertIsArray(actual: $site);

		return (new PortalShell())->project(portal: $site['portal']);
	}//end projected()

	/**
	 * The resident menu opens with the card label and the greeting and the
	 * company card both name the organisation from its own facts.
	 *
	 * @return void
	 */
	public function testTheResidentMenuOpensWithTheOrganisationsName(): void {
		$shell = $this->projected();

		$this->assertSame(expected: 'Je bent ingelogd voor', actual: $shell['residentMenu']['cardLabel']);
		$this->assertStringContainsString(needle: '{organisationName}', haystack: $shell['greetingLine']);
		$this->assertStringStartsWith(prefix: 'Je bent ingelogd voor', string: $shell['greetingLine']);
		$this->assertSame(expected: 'organisationName', actual: $shell['organisationCard']['rows'][0]['fact']);
	}//end testTheResidentMenuOpensWithTheOrganisationsName()
}//end class
