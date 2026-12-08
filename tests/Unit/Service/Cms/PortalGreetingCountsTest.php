<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalGreetingCounts;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * greeting-intro-and-organisation-chooser: the counted sentence's clauses
 * reach the site well formed only (a known count, a singular, a plural).
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-add-a-counted-sentence-to-the-greeting-line
 */
class PortalGreetingCountsTest extends TestCase {

	public function testTheShellServesNoClausesByDefault(): void {
		$shell = (new PortalShell())->project(portal: []);

		$this->assertSame([], $shell['greetingCounts']);
	}//end testTheShellServesNoClausesByDefault()

	public function testTheShellCarriesThePortalsClauses(): void {
		$shell = (new PortalShell())->project(
			portal: ['greetingCounts' => [['count' => 'yourTurn', 'one' => 'één zaak wacht op jou', 'other' => '{count} zaken wachten op jou']]]
		);

		$this->assertSame(
			[['count' => 'yourTurn', 'one' => 'één zaak wacht op jou', 'other' => '{count} zaken wachten op jou']],
			$shell['greetingCounts']
		);
	}//end testTheShellCarriesThePortalsClauses()

	public function testClausesKeepAKnownCountTheirWordingAndLanguages(): void {
		$clauses = (new PortalGreetingCounts())->project(
			counts: [
				[
					'count'  => 'closedToday',
					'one'    => ' je inschrijving is vandaag afgerond ',
					'other'  => '{count} zaken zijn vandaag afgerond',
					'labels' => [
						'en'      => ['one' => 'your registration was completed today'],
						'english' => ['one' => 'not a language code'],
						'de'      => ['other' => 'no singular'],
					],
				],
				['count' => 'yourTurn', 'one' => 'één zaak wacht op jou'],
				['count' => 'yourTurn', 'one' => 'a second clause for the same count'],
				['count' => 'everything', 'one' => 'alles'],
				['count' => 'closedToday'],
				'x',
			]
		);

		$this->assertSame(
			[
				[
					'count'  => 'closedToday',
					'one'    => 'je inschrijving is vandaag afgerond',
					'other'  => '{count} zaken zijn vandaag afgerond',
					'labels' => ['en' => ['one' => 'your registration was completed today', 'other' => 'your registration was completed today']],
				],
				['count' => 'yourTurn', 'one' => 'één zaak wacht op jou', 'other' => 'één zaak wacht op jou'],
			],
			$clauses
		);
	}//end testClausesKeepAKnownCountTheirWordingAndLanguages()

	public function testAMapOrAScalarIsNoListOfClauses(): void {
		$counts = new PortalGreetingCounts();

		$this->assertSame([], $counts->project(counts: ['a' => ['count' => 'yourTurn', 'one' => 'x']]));
		$this->assertSame([], $counts->project(counts: 'yourTurn'));
		$this->assertSame([], $counts->project(counts: null));
	}//end testAMapOrAScalarIsNoListOfClauses()
	public function testANonScalarWordingIsNoWording(): void {
		$counts = new PortalGreetingCounts();

		$this->assertSame([], $counts->project(counts: [['count' => 'yourTurn', 'one' => ['nested']]]));
		$this->assertSame(
			[['count' => 'yourTurn', 'one' => 'Jij bent', 'other' => 'Jij bent']],
			$counts->project(counts: [['count' => 'yourTurn', 'one' => 'Jij bent', 'other' => ['nested']]])
		);
	}//end testANonScalarWordingIsNoWording()
}//end class
