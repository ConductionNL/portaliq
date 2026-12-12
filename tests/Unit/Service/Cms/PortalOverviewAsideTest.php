<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOrganisationCard;
use OCA\Portaliq\Service\Cms\PortalOverviewAside;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * overview-facts-check-and-aside: the facts check, the organisation card's
 * side placement and the overview's side blocks reach the site well formed
 * only; links stay inside the site.
 *
 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
 */
class PortalOverviewAsideTest extends TestCase {

	public function testTheShellServesNoCheckAndNoBlocksByDefault(): void {
		$shell = (new PortalShell())->project(portal: []);

		$this->assertSame([], $shell['factsCheck']);
		$this->assertSame([], $shell['overviewAside']);
	}//end testTheShellServesNoCheckAndNoBlocksByDefault()

	public function testTheCardKeepsPlacementIntroLinkAndChangeLinks(): void {
		$card = (new PortalOrganisationCard())->project(
			card: [
				'title'     => 'Klopt je inschrijving nog?',
				'placement' => 'aside',
				'intro'     => ' Controleer ze af en toe. ',
				'intros'    => ['en' => 'Check them now and then.'],
				'link'      => ['label' => 'Al je gegevens', 'route' => '/mijn/details', 'labels' => ['en' => 'All your details']],
				'rows'      => [
					['label' => 'Vestiging', 'fact' => 'address', 'change' => ['label' => 'Wijzigen', 'route' => '/verhuizing-doorgeven']],
					['label' => 'Handelsnamen', 'fact' => 'tradeNames', 'change' => ['label' => 'Wijzigen', 'route' => 'https://elsewhere.example']],
				],
			]
		);

		$this->assertSame('aside', $card['placement']);
		$this->assertSame('Controleer ze af en toe.', $card['intro']);
		$this->assertSame(['en' => 'Check them now and then.'], $card['intros']);
		$this->assertSame(['label' => 'Al je gegevens', 'route' => '/mijn/details', 'labels' => ['en' => 'All your details']], $card['link']);
		$this->assertSame(['label' => 'Wijzigen', 'route' => '/verhuizing-doorgeven'], $card['rows'][0]['change']);
		$this->assertArrayNotHasKey('change', $card['rows'][1]);
	}//end testTheCardKeepsPlacementIntroLinkAndChangeLinks()

	public function testAnUnknownPlacementOrABadLinkIsLeftOut(): void {
		$card = (new PortalOrganisationCard())->project(
			card: [
				'title'     => 'Je organisatie',
				'placement' => 'top',
				'link'      => ['label' => 'Bekijken', 'route' => '//elsewhere.example/x'],
				'rows'      => [['label' => 'Naam', 'fact' => 'organisationName']],
			]
		);

		$this->assertArrayNotHasKey('placement', $card);
		$this->assertArrayNotHasKey('link', $card);
	}//end testAnUnknownPlacementOrABadLinkIsLeftOut()

	public function testTheBlocksKeepTitleTextToneAndAnInSiteLinkOnly(): void {
		$blocks = (new PortalOverviewAside())->project(
			blocks: [
				['title' => 'Zo herken je KVK', 'text' => 'KVK stuurt nooit een link.', 'tone' => 'tint', 'titles' => ['en' => 'How to recognise KVK']],
				['title' => 'Hulp nodig?', 'text' => 'Bel ons.', 'tone' => 'loud', 'link' => ['label' => 'Vraag stellen', 'route' => '/mijn/cases']],
				['title' => 'Geen tekst'],
				['title' => 'Weg', 'text' => 'Ga.', 'link' => ['label' => 'Elders', 'route' => 'javascript:alert(1)']],
				'x',
			]
		);

		$this->assertSame(
			[
				['title' => 'Zo herken je KVK', 'text' => 'KVK stuurt nooit een link.', 'titles' => ['en' => 'How to recognise KVK'], 'tone' => 'tint'],
				['title' => 'Hulp nodig?', 'text' => 'Bel ons.', 'link' => ['label' => 'Vraag stellen', 'route' => '/mijn/cases']],
				['title' => 'Weg', 'text' => 'Ga.'],
			],
			$blocks
		);
		$this->assertSame([], (new PortalOverviewAside())->project(blocks: ['a' => ['title' => 'T', 'text' => 'x']]));
	}//end testTheBlocksKeepTitleTextToneAndAnInSiteLinkOnly()

	public function testABlockKeepsAnIconNameOnly(): void {
		$blocks = (new PortalOverviewAside())->project(
			blocks: [
				['title' => 'Zo herken je KVK', 'text' => 'x', 'icon' => 'ShieldCheck'],
				['title' => 'Hulp', 'text' => 'y', 'icon' => '<svg onload=1>'],
				['title' => 'Meer', 'text' => 'z', 'icon' => ['ShieldCheck']],
			]
		);

		$this->assertSame('ShieldCheck', $blocks[0]['icon']);
		$this->assertArrayNotHasKey('icon', $blocks[1]);
		$this->assertArrayNotHasKey('icon', $blocks[2]);
	}//end testABlockKeepsAnIconNameOnly()

	public function testAtMostFourBlocks(): void {
		$blocks = array_fill(0, 9, ['title' => 'T', 'text' => 'x']);

		$this->assertCount(PortalOverviewAside::MAX_BLOCKS, (new PortalOverviewAside())->project(blocks: $blocks));
	}//end testAtMostFourBlocks()

	/**
	 * A block keeps its texts per language and its link's labels per
	 * language; a title that is not text leaves the block out.
	 *
	 * @return void
	 */
	public function testTextsAndLinkLabelsPerLanguage(): void {
		$blocks = (new PortalOverviewAside())->project(
			blocks: [
				['title' => ['Niet'], 'text' => 'x'],
				[
					'title' => 'Hulp',
					'text' => 'Bel ons.',
					'texts' => ['en' => 'Call us.', 'xx-yyy' => 'no', 'de' => ['nein']],
					'link' => ['label' => 'Vraag', 'route' => '/mijn/cases', 'labels' => ['en' => 'Ask']],
				],
			]
		);

		$this->assertSame(
			[['title' => 'Hulp', 'text' => 'Bel ons.', 'texts' => ['en' => 'Call us.'], 'link' => ['label' => 'Vraag', 'route' => '/mijn/cases', 'labels' => ['en' => 'Ask']]]],
			$blocks
		);
	}//end testTextsAndLinkLabelsPerLanguage()
}//end class
