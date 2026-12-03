<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOrganisationCard;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * example-site-mijn-kvk T03: the card about the signed-in company reaches the
 * site well formed only: a heading, rows of a label and a claim name, a note,
 * each optionally per language. Values never come from the portal.
 *
 * @spec openspec/changes/example-site-mijn-kvk/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002
 */
class PortalOrganisationCardTest extends TestCase {

	public function testACardWithoutTitleOrRowsIsNoCard(): void {
		$card = new PortalOrganisationCard();

		$this->assertSame([], $card->project(card: null));
		$this->assertSame([], $card->project(card: 'x'));
		$this->assertSame([], $card->project(card: ['title' => 'Je organisatie']));
		$this->assertSame([], $card->project(card: ['title' => 'Je organisatie', 'rows' => [['label' => 'Naam']]]));
		$this->assertSame([], $card->project(card: ['title' => ' ', 'rows' => [['label' => 'Naam', 'fact' => 'organisationName']]]));
		$this->assertSame([], (new PortalShell())->project(portal: [])['organisationCard']);
	}//end testACardWithoutTitleOrRowsIsNoCard()

	public function testTheCardKeepsLabelsClaimNamesAndLanguagesOnly(): void {
		$this->assertSame(
			[
				'title'  => 'Je organisatie',
				'titles' => ['en' => 'Your organisation'],
				'rows'   => [
					['label' => 'Naam', 'fact' => 'organisationName', 'labels' => ['en' => 'Name']],
					['label' => 'KVK-nummer', 'fact' => 'kvkNumber'],
				],
				'note'   => 'Gegevens uit het Handelsregister.',
				'notes'  => ['en' => 'Details from the Business Register.'],
			],
			(new PortalShell())->project(
				portal: [
					'organisationCard' => [
						'title'  => ' Je organisatie ',
						'titles' => ['en' => 'Your organisation', 'x y' => 'no', 'de' => ['no']],
						'rows'   => [
							['label' => 'Naam', 'fact' => 'organisationName', 'labels' => ['en' => 'Name'], 'value' => 'not from the portal'],
							['label' => 'Kapot', 'fact' => 'a b'],
							['label' => 'Ook kapot', 'fact' => '{kvkNumber}'],
							'x',
							['label' => '', 'fact' => 'legalForm'],
							['label' => 'KVK-nummer', 'fact' => 'kvkNumber', 'labels' => 'x'],
						],
						'note'   => 'Gegevens uit het Handelsregister.',
						'notes'  => ['en' => 'Details from the Business Register.'],
						'secret' => 'x',
					],
				]
			)['organisationCard']
		);
	}//end testTheCardKeepsLabelsClaimNamesAndLanguagesOnly()

	public function testAtMostTwelveRows(): void {
		$rows = [];
		for ($i = 0; $i < 20; $i++) {
			$rows[] = ['label' => 'Rij '.$i, 'fact' => 'fact'.$i];
		}

		$this->assertCount(PortalOrganisationCard::MAX_ROWS, (new PortalOrganisationCard())->project(card: ['title' => 'T', 'rows' => $rows])['rows']);
	}//end testAtMostTwelveRows()
}//end class
