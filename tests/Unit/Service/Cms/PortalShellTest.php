<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalFooter;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * portal-theme-blocks-and-contributed-pages REQ-PTB-004 and REQ-PTB-005: the
 * content API projects the portal's header shape, register destination and
 * footer onto named keys, and drops what a visitor cannot follow.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
 * @spec openspec/specs/site-chrome/spec.md
 */
class PortalShellTest extends TestCase {

	public function testTheHeaderSearchIsOffUntilEnabledAndOpensAnInSitePage(): void {
		$shell = new PortalShell();

		$this->assertSame(['enabled' => false, 'label' => '', 'placeholder' => '', 'route' => '/zoeken'], $shell->headerSearch(portal: []));
		$this->assertSame(
			['enabled' => true, 'label' => '', 'placeholder' => 'Zoek een cursus', 'route' => '/cursussen'],
			$shell->headerSearch(portal: ['headerSearch' => ['enabled' => true, 'placeholder' => ' Zoek een cursus ', 'route' => '/cursussen']])
		);
		// A declared box shows without `enabled`, as lane L3 writes it.
		$this->assertSame(
			['enabled' => true, 'label' => 'Zoeken op de website', 'placeholder' => '', 'route' => '/zoeken'],
			$shell->headerSearch(portal: ['headerSearch' => ['label' => 'Zoeken op de website', 'route' => '/zoeken']])
		);
		// Switched off, or a truthy string, is off; an address elsewhere is not a search page.
		$this->assertFalse($shell->headerSearch(portal: ['headerSearch' => ['enabled' => false, 'label' => 'Zoeken']])['enabled']);
		$this->assertSame(
			['enabled' => false, 'label' => '', 'placeholder' => '', 'route' => '/zoeken'],
			$shell->headerSearch(portal: ['headerSearch' => ['enabled' => 'yes', 'route' => '//evil.example/zoek']])
		);
	}//end testTheHeaderSearchIsOffUntilEnabledAndOpensAnInSitePage()

	public function testTheProjectionServesTheHeaderSearchAndTheAccountLabel(): void {
		$projected = (new PortalShell())->project(portal: [
			'headerSearch' => ['enabled' => true],
			'accountLabel' => ' Mijn Wilgenboom ',
		]);

		$this->assertTrue($projected['headerSearch']['enabled']);
		$this->assertSame('Mijn Wilgenboom', $projected['accountLabel']);
		$this->assertSame('', (new PortalShell())->project(portal: [])['accountLabel']);
		// The line under the greeting (greeting-line-names-the-account).
		$this->assertSame('Je bent ingelogd voor {organisationName}.', (new PortalShell())->project(portal: ['greetingLine' => ' Je bent ingelogd voor {organisationName}. '])['greetingLine']);
		$this->assertSame('', (new PortalShell())->project(portal: ['greetingLine' => ['x']])['greetingLine']);
		// That line per language (greeting-line-in-the-page-language): language tags only, empty left out.
		$this->assertSame(
			['en' => 'You are logged in for {organisationName}.', 'en-GB' => 'Signed in for {organisationName}.'],
			(new PortalShell())->project(portal: ['greetingLines' => [
				'en'    => ' You are logged in for {organisationName}. ',
				'en-GB' => 'Signed in for {organisationName}.',
				'fr'    => '',
				'not a tag' => 'x',
				'de'    => ['x'],
			]])['greetingLines']
		);
		$this->assertSame([], (new PortalShell())->project(portal: ['greetingLines' => 'x'])['greetingLines']);
		// The buttons beside the greeting (greeting-actions-from-the-portal): well formed, at most two.
		$this->assertSame([], (new PortalShell())->project(portal: [])['greetingActions']);
		$this->assertSame([], (new PortalShell())->project(portal: ['greetingActions' => 'x'])['greetingActions']);
		$this->assertSame(
			[
				['label' => 'Iets aanvragen of melden', 'route' => '/woo-verzoek-indienen', 'labels' => ['en' => 'Request or report something']],
				['label' => 'Uw gegevens bekijken', 'route' => '/mijn/details'],
			],
			(new PortalShell())->project(
				portal: [
					'greetingActions' => [
						['label' => ' Iets aanvragen of melden ', 'route' => '/woo-verzoek-indienen', 'labels' => ['en' => 'Request or report something', 'x y' => 'no', 'de' => ['no']]],
						['label' => 'Elders', 'route' => 'https://example.com/'],
						['label' => 'Dubbel', 'route' => '//example.com/'],
						['label' => '', 'route' => '/mijn'],
						['label' => 'Uw gegevens bekijken', 'route' => '/mijn/details', 'labels' => 'x'],
						['label' => 'Derde', 'route' => '/contact'],
					],
				]
			)['greetingActions']
		);
		// The card label of the resident menu (resident-menu-badges-and-cards).
		$this->assertSame(['cardLabel' => 'U regelt het voor'], (new PortalShell())->project(portal: ['residentMenu' => ['cardLabel' => ' U regelt het voor ', 'secret' => 'x']])['residentMenu']);
		$this->assertSame([], (new PortalShell())->project(portal: ['residentMenu' => 'x'])['residentMenu']);
	}//end testTheProjectionServesTheHeaderSearchAndTheAccountLabel()

	/**
	 * The portal's own menu groups and the cases display reach the site, well
	 * formed only (zuiddrecht-resident-pages-match-the-boards).
	 *
	 * @return void
	 */
	public function testTheProjectionServesTheMenuGroupsAndTheCasesDisplay(): void {
		$projected = (new PortalShell())->project(portal: [
			'residentMenu' => [
				'cardLabel' => 'U regelt het voor',
				'groups'    => [
					['title' => ' Mijn Zuiddrecht ', 'items' => ['overview', 'inbox', 'bad name', 7, '']],
					['title' => '', 'items' => ['cases']],
					['title' => 'Leeg', 'items' => []],
					'x',
					['title' => 'Vragen en meldingen', 'items' => ['portaliq:meldingen']],
				],
			],
			'myCases'      => ['display' => 'rows'],
		]);
		$this->assertSame(
			expected: [
				'cardLabel' => 'U regelt het voor',
				'groups'    => [
					['title' => 'Mijn Zuiddrecht', 'items' => ['overview', 'inbox']],
					['title' => 'Vragen en meldingen', 'items' => ['portaliq:meldingen']],
				],
			],
			actual: $projected['residentMenu']
		);
		$this->assertSame(expected: ['display' => 'rows'], actual: $projected['myCases']);
		$this->assertSame(expected: ['display' => 'folders'], actual: (new PortalShell())->project(portal: ['myCases' => ['display' => 'folders']])['myCases']);
		$this->assertSame(expected: [], actual: (new PortalShell())->project(portal: ['myCases' => ['display' => 'cards']])['myCases']);
		$this->assertSame(expected: [], actual: (new PortalShell())->project(portal: [])['myCases']);
	}//end testTheProjectionServesTheMenuGroupsAndTheCasesDisplay()

	/**
	 * The items a portal leaves out of the menu reach the site by name, well
	 * formed only and never `overview` (resident-menu-leave-out).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu
	 */
	public function testTheProjectionServesTheItemsLeftOut(): void {
		$projected = (new PortalShell())->project(portal: [
			'residentMenu' => ['leaveOut' => ['cases', 'tasks', 'access', 'tasks', 'overview', 'bad name', 7]],
		]);
		$this->assertSame(expected: ['leaveOut' => ['cases', 'tasks', 'access']], actual: $projected['residentMenu']);
		$this->assertSame(expected: [], actual: (new PortalShell())->project(portal: ['residentMenu' => ['leaveOut' => 'cases']])['residentMenu']);
	}//end testTheProjectionServesTheItemsLeftOut()

	public function testTheFooterServesItsButtonAndContactColumnOnNamedKeys(): void {
		$footer = (new PortalFooter())->project(portal: ['footer' => [
			'cta'     => ['label' => 'Contact en schooltijden', 'href' => '/contact', 'style' => 'x'],
			'contact' => [
				'title' => 'Contact',
				'lines' => [
					['text' => 'Wilgenlaan 12, Zuiddrecht'],
					['text' => 'E-mail: [e-mailadres]', 'href' => 'mailto:info@example.org'],
					['text' => 'Script', 'href' => 'javascript:alert(1)'],
					['href' => '/leeg'],
				],
			],
		]]);

		$this->assertSame(['label' => 'Contact en schooltijden', 'href' => '/contact'], $footer['cta']);
		$this->assertSame(
			['title' => 'Contact', 'lines' => [
				['text' => 'Wilgenlaan 12, Zuiddrecht'],
				['text' => 'E-mail: [e-mailadres]', 'href' => 'mailto:info@example.org'],
				['text' => 'Script'],
			]],
			$footer['contact']
		);
	}//end testTheFooterServesItsButtonAndContactColumnOnNamedKeys()

	public function testAFooterButtonThatLeadsNowhereIsDropped(): void {
		$footer = (new PortalFooter())->project(portal: ['footer' => ['cta' => ['label' => 'Klik', 'href' => 'javascript:x'], 'contact' => ['title' => 'Contact', 'lines' => []]]]);

		$this->assertNull($footer['cta']);
		$this->assertNull($footer['contact']);
	}//end testAFooterButtonThatLeadsNowhereIsDropped()

	public function testTheSignInCardsAreServedPerModeTheyCanBeOfferedFor(): void {
		$auth = (new PortalShell())->authentication(portal: ['authentication' => [
			'modes'      => ['nextcloud', 'digid'],
			'modeLabels' => [
				'nextcloud' => ['title' => 'Ik ben leerling', 'button' => 'Inloggen met je schoolaccount', 'hint' => '', 'secret' => 'x'],
				'digid'     => ['title' => 'Ik ben ouder of verzorger', 'text' => 'Om uw kind ziek te melden.'],
				'public'    => ['title' => 'Niet een manier om in te loggen'],
				'eidas'     => ['title' => ''],
			],
			'signInPage' => [
				'title'     => 'Inloggen op Mijn Vaartveld',
				'intro'     => 'Kies wie je bent.',
				'notice'    => ['text' => 'Wachtwoord vergeten? Vraag het bij de receptie.'],
				'staffLink' => ['text' => 'Werkt u hier?', 'label' => 'Log in op de werkplek', 'href' => 'javascript:x'],
				'panel'     => ['title' => 'Alles op een plek', 'items' => [['title' => 'Rooster', 'text' => 'Je lessen van vandaag'], ['text' => 'zonder titel']]],
			],
		]]);

		$this->assertSame(
			[
				'nextcloud' => ['title' => 'Ik ben leerling', 'button' => 'Inloggen met je schoolaccount'],
				'digid'     => ['title' => 'Ik ben ouder of verzorger', 'text' => 'Om uw kind ziek te melden.'],
			],
			$auth['modeLabels']
		);
		$this->assertSame(
			[
				'title'  => 'Inloggen op Mijn Vaartveld',
				'intro'  => 'Kies wie je bent.',
				'notice' => ['text' => 'Wachtwoord vergeten? Vraag het bij de receptie.'],
				'panel'  => ['title' => 'Alles op een plek', 'items' => [['title' => 'Rooster', 'text' => 'Je lessen van vandaag']]],
			],
			$auth['signInPage']
		);
	}//end testTheSignInCardsAreServedPerModeTheyCanBeOfferedFor()

	public function testAPortalWithoutSignInTextServesNone(): void {
		$auth = (new PortalShell())->authentication(portal: ['authentication' => ['modes' => ['digid'], 'modeLabels' => 'x', 'signInPage' => ['notice' => ['title' => 'Zonder tekst']]]]);

		$this->assertSame(['modes' => ['digid']], $auth);
	}//end testAPortalWithoutSignInTextServesNone()

	public function testAnUnknownOrMissingHeaderVariantIsDouble(): void {
		$shell = new PortalShell();

		$this->assertSame('double', $shell->headerVariant(portal: []));
		$this->assertSame('double', $shell->headerVariant(portal: ['headerVariant' => 'x']));
		$this->assertSame('double', $shell->headerVariant(portal: ['headerVariant' => ['single']]));
		$this->assertSame('single', $shell->headerVariant(portal: ['headerVariant' => 'single']));
	}//end testAnUnknownOrMissingHeaderVariantIsDouble()

	public function testTheSignedInHeaderVariantIsKnownOrEmpty(): void {
		$shell = new PortalShell();

		$this->assertSame('', $shell->project(portal: [])['signedInHeaderVariant']);
		$this->assertSame('', $shell->project(portal: ['signedInHeaderVariant' => 'x'])['signedInHeaderVariant']);
		$this->assertSame('double', $shell->project(portal: ['headerVariant' => 'single', 'signedInHeaderVariant' => 'double'])['signedInHeaderVariant']);
	}//end testTheSignedInHeaderVariantIsKnownOrEmpty()

	/**
	 * @spec openspec/specs/site-chrome/spec.md#requirement-mijn-lindenmark-offers-french-and-german-req-sfg-004
	 *
	 * @return void
	 */
	public function testAnUnknownOrMissingLanguageSwitchShowsTheNames(): void {
		$shell = new PortalShell();

		$this->assertSame(expected: 'names', actual: $shell->languageSwitch(portal: []));
		$this->assertSame(expected: 'names', actual: $shell->languageSwitch(portal: ['languageSwitch' => 'flags']));
		$this->assertSame(expected: 'names', actual: $shell->languageSwitch(portal: ['languageSwitch' => ['codes']]));
		$this->assertSame(expected: 'codes', actual: $shell->languageSwitch(portal: ['languageSwitch' => 'codes']));
		$this->assertSame(expected: 'codes', actual: $shell->project(portal: ['languageSwitch' => 'codes'])['languageSwitch']);
	}//end testAnUnknownOrMissingLanguageSwitchShowsTheNames()

	/**
	 * A portal switches the messages page's filter chips on only with a real true.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-may-be-filtered-by-tabs-and-marked-read-at-once
	 *
	 * @return void
	 */
	public function testTheInboxTabsAreOnOnlyWhenThePortalSaysTrue(): void {
		$shell = new PortalShell();

		$this->assertFalse(condition: $shell->project(portal: [])['inboxTabs']);
		$this->assertFalse(condition: $shell->project(portal: ['inboxTabs' => 'yes'])['inboxTabs']);
		$this->assertTrue(condition: $shell->project(portal: ['inboxTabs' => true])['inboxTabs']);
	}//end testTheInboxTabsAreOnOnlyWhenThePortalSaysTrue()

	/**
	 * A portal draws sender and record on one line only with a real true.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-draw-a-messages-sender-and-record-on-one-line
	 *
	 * @return void
	 */
	public function testTheInboxFromLineIsOnOnlyWhenThePortalSaysTrue(): void {
		$shell = new PortalShell();

		$this->assertFalse(condition: $shell->project(portal: [])['inboxFromLine']);
		$this->assertFalse(condition: $shell->project(portal: ['inboxFromLine' => 1])['inboxFromLine']);
		$this->assertTrue(condition: $shell->project(portal: ['inboxFromLine' => true])['inboxFromLine']);
		$this->assertNull(actual: $shell->project(portal: [])['inboxSplit']);
		$split = $shell->project(portal: ['inboxSplit' => ['intro' => ' Je hebt {count} berichten. ', 'intros' => ['en' => 'You have {count} messages.', 'x y' => 'no'], 'senderMark' => 'KVK-ORGANISATIE', 'listNote' => 7]])['inboxSplit'];
		$this->assertSame(expected: 'Je hebt {count} berichten.', actual: $split['intro']);
		$this->assertSame(expected: ['en' => 'You have {count} messages.'], actual: $split['intros']);
		$this->assertSame(expected: 'KVK-ORGA', actual: $split['senderMark']);
		$this->assertSame(expected: '7', actual: $split['listNote']);
		$this->assertSame(expected: '', actual: $split['detailNote']);
		$this->assertSame(expected: '', actual: $split['detailNoteIconPath']);
		$this->assertSame(expected: 'M12,1L3,5V11Z', actual: $shell->project(portal: ['inboxSplit' => ['detailNoteIconPath' => ' M12,1L3,5V11Z ']])['inboxSplit']['detailNoteIconPath']);
		$this->assertSame(expected: '', actual: $shell->project(portal: ['inboxSplit' => ['detailNoteIconPath' => '"/><script>']])['inboxSplit']['detailNoteIconPath']);
		$this->assertFalse(condition: $split['readOnOpen']);
		$this->assertFalse(condition: $split['markUnread']);
		$this->assertFalse(condition: $split['openFiles']);
		$this->assertFalse(condition: $split['downloadAtEnd']);
		$this->assertFalse(condition: $split['compactFileButtons']);
		$this->assertSame(expected: '', actual: $split['fileIconPath']);
		$this->assertTrue(condition: $shell->project(portal: ['inboxSplit' => ['downloadAtEnd' => true, 'compactFileButtons' => true]])['inboxSplit']['compactFileButtons']);
		$this->assertSame(expected: 'M5,20H19V18H5', actual: $shell->project(portal: ['inboxSplit' => ['downloadIconPath' => 'M5,20H19V18H5']])['inboxSplit']['downloadIconPath']);
		$this->assertSame(expected: '', actual: $shell->project(portal: ['inboxSplit' => ['settingsIconPath' => '<svg onload=x>']])['inboxSplit']['settingsIconPath']);
		$this->assertTrue(condition: $shell->project(portal: ['inboxSplit' => ['openFiles' => true]])['inboxSplit']['openFiles']);
		$this->assertTrue(condition: $shell->project(portal: ['inboxSplit' => ['readOnOpen' => true, 'markUnread' => true]])['inboxSplit']['markUnread']);
		$this->assertFalse(condition: $shell->project(portal: ['inboxSplit' => ['readOnOpen' => 'yes']])['inboxSplit']['readOnOpen']);
		$this->assertNull(actual: $shell->project(portal: [])['detailsRecord']);
		$this->assertNull(actual: $shell->project(portal: ['detailsRecord' => ['a', 'b']])['detailsRecord']);
		$record = $shell->project(portal: ['detailsRecord' => ['title' => ' {tradeName} ', 'organisation' => true, 'main' => [['title' => 'Onderneming', 'rows' => [['label' => 'KVK-nummer', 'value' => '{kvkNumber}']], 'labelWidth' => 220, 'odd' => 1.5]]]])['detailsRecord'];
		$this->assertSame(expected: '{tradeName}', actual: $record['title']);
		$this->assertTrue(condition: $record['organisation']);
		$this->assertSame(expected: ['title' => 'Onderneming', 'rows' => [['label' => 'KVK-nummer', 'value' => '{kvkNumber}']], 'labelWidth' => 220], actual: $record['main'][0]);
	}//end testTheInboxFromLineIsOnOnlyWhenThePortalSaysTrue()

	/**
	 * The header tools pass only a true account menu and routes (boards conduction/PtHeader, commonground/PtHeader).
	 *
	 * @return void
	 */
	public function testTheHeaderToolsPassOnlyRoutesAndATrueAccountMenu(): void {
		$shell = new PortalShell();

		$this->assertNull(actual: $shell->project(portal: [])['headerTools']);
		$this->assertSame(
			expected: ['accountMenu' => true, 'notifications' => '/mijn/inbox'],
			actual: $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'notifications' => '/mijn/inbox', 'help' => 'https://example.org']])['headerTools']
		);
		$this->assertSame(
			expected: ['accountMenu' => false, 'help' => '/hulp'],
			actual: $shell->project(portal: ['headerTools' => ['accountMenu' => 'yes', 'help' => '/hulp']])['headerTools']
		);
	}//end testTheHeaderToolsPassOnlyRoutesAndATrueAccountMenu()

	/**
	 * The account menu's entries, the organisation chip, the signed-out word and the languages in
	 * the menu reach the site; languagesInMenu only with the menu itself (board conduction/PtHeader).
	 *
	 * @return void
	 */
	public function testTheHeaderToolsKeepTheMenuEntriesAndLanguagesInTheMenu(): void {
		$shell = new PortalShell();

		$tools = $shell->project(
			portal: [
				'headerTools' => [
					'accountMenu'     => true,
					'languagesInMenu' => true,
					'organisation'    => '/mijn/details',
					'signIn'          => ['nl' => 'Inloggen', 'en' => 'Log in'],
					'menuItems'       => [['route' => '/mijn/details', 'label' => ['nl' => 'Je gegevens']], 'kapot'],
				],
			]
		)['headerTools'];
		$this->assertTrue(condition: $tools['languagesInMenu']);
		$this->assertSame(expected: '/mijn/details', actual: $tools['organisation']);
		$this->assertSame(expected: ['nl' => 'Inloggen', 'en' => 'Log in'], actual: $tools['signIn']);
		$this->assertSame(expected: [['route' => '/mijn/details', 'label' => ['nl' => 'Je gegevens']]], actual: $tools['menuItems']);

		$noMenu = $shell->project(portal: ['headerTools' => ['languagesInMenu' => true, 'organisation' => 'https://example.org']])['headerTools'];
		$this->assertSame(expected: ['accountMenu' => false], actual: $noMenu);
	}//end testTheHeaderToolsKeepTheMenuEntriesAndLanguagesInTheMenu()

	/**
	 * The own area first in the account menu reaches the site only with the menu itself and only
	 * as true (board conduction/PtChrome).
	 *
	 * @return void
	 */
	public function testTheOwnAreaFirstHoldsOnlyWithTheAccountMenu(): void {
		$shell = new PortalShell();

		$tools = $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'accountEntryFirst' => true]])['headerTools'];
		$this->assertTrue(condition: $tools['accountEntryFirst']);

		$noMenu = $shell->project(portal: ['headerTools' => ['accountEntryFirst' => true]])['headerTools'];
		$this->assertArrayNotHasKey(key: 'accountEntryFirst', array: $noMenu);

		$notTrue = $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'accountEntryFirst' => 'yes']])['headerTools'];
		$this->assertArrayNotHasKey(key: 'accountEntryFirst', array: $notTrue);
	}//end testTheOwnAreaFirstHoldsOnlyWithTheAccountMenu()

	/**
	 * The route of the account menu's first entry holds only with the menu and only as a route.
	 *
	 * @return void
	 */
	public function testTheAccountRouteHoldsOnlyWithTheAccountMenuAndAsARoute(): void {
		$shell = new PortalShell();

		$tools = $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'accountEntryRoute' => '/account']])['headerTools'];
		$this->assertSame(expected: '/account', actual: $tools['accountEntryRoute']);

		$noMenu = $shell->project(portal: ['headerTools' => ['accountEntryRoute' => '/account']])['headerTools'];
		$this->assertArrayNotHasKey(key: 'accountEntryRoute', array: $noMenu);

		$notRoute = $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'accountEntryRoute' => 'account']])['headerTools'];
		$this->assertArrayNotHasKey(key: 'accountEntryRoute', array: $notRoute);
	}//end testTheAccountRouteHoldsOnlyWithTheAccountMenuAndAsARoute()

	/**
	 * The languages as one globe button reach the site only as true (board conduction/PtChrome).
	 *
	 * @return void
	 */
	public function testTheLanguageButtonHoldsOnlyAsTrue(): void {
		$shell = new PortalShell();

		$tools = $shell->project(portal: ['headerTools' => ['languageMenu' => true]])['headerTools'];
		$this->assertTrue(condition: $tools['languageMenu']);

		$notTrue = $shell->project(portal: ['headerTools' => ['languageMenu' => 'yes']])['headerTools'];
		$this->assertArrayNotHasKey(key: 'languageMenu', array: $notTrue);

		$unset = $shell->project(portal: ['headerTools' => ['accountMenu' => true]])['headerTools'];
		$this->assertArrayNotHasKey(key: 'languageMenu', array: $unset);
	}//end testTheLanguageButtonHoldsOnlyAsTrue()

	/**
	 * The organisation switch reaches the site only with the account menu and only as true (board
	 * conduction/PtChrome).
	 *
	 * @return void
	 */
	public function testTheOrganisationSwitchHoldsOnlyWithTheAccountMenu(): void {
		$shell = new PortalShell();

		$tools = $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'organisationSwitch' => true]])['headerTools'];
		$this->assertTrue(condition: $tools['organisationSwitch']);

		$noMenu = $shell->project(portal: ['headerTools' => ['organisationSwitch' => true]])['headerTools'];
		$this->assertArrayNotHasKey(key: 'organisationSwitch', array: $noMenu);

		$notTrue = $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'organisationSwitch' => 1]])['headerTools'];
		$this->assertArrayNotHasKey(key: 'organisationSwitch', array: $notTrue);
	}//end testTheOrganisationSwitchHoldsOnlyWithTheAccountMenu()

	/**
	 * The account part of the phone menu reaches the site only with the account menu and only as
	 * true (board conduction/PtChromePhone).
	 *
	 * @return void
	 */
	public function testThePhoneMenuHoldsTheAccountOnlyWithTheAccountMenu(): void {
		$shell = new PortalShell();

		$tools = $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'phoneMenuHoldsAccount' => true]])['headerTools'];
		$this->assertTrue(condition: $tools['phoneMenuHoldsAccount']);

		$noMenu = $shell->project(portal: ['headerTools' => ['phoneMenuHoldsAccount' => true]])['headerTools'];
		$this->assertArrayNotHasKey(key: 'phoneMenuHoldsAccount', array: $noMenu);

		$notTrue = $shell->project(portal: ['headerTools' => ['accountMenu' => true, 'phoneMenuHoldsAccount' => 'yes']])['headerTools'];
		$this->assertArrayNotHasKey(key: 'phoneMenuHoldsAccount', array: $notTrue);
	}//end testThePhoneMenuHoldsTheAccountOnlyWithTheAccountMenu()

	/**
	 * The phone's menu as an icon on the logo row reaches the site only as true, with or without the
	 * account menu (board conduction/PtHomePhone).
	 *
	 * @return void
	 */
	public function testTheCompactMenuHoldsOnlyAsTrue(): void {
		$shell = new PortalShell();

		$tools = $shell->project(portal: ['headerTools' => ['compactMenu' => true]])['headerTools'];
		$this->assertTrue(condition: $tools['compactMenu']);

		$notTrue = $shell->project(portal: ['headerTools' => ['compactMenu' => 'yes']])['headerTools'];
		$this->assertArrayNotHasKey(key: 'compactMenu', array: $notTrue);

		$unset = $shell->project(portal: ['headerTools' => ['accountMenu' => true]])['headerTools'];
		$this->assertArrayNotHasKey(key: 'compactMenu', array: $unset);
	}//end testTheCompactMenuHoldsOnlyAsTrue()

	/**
	 * The page heads keep trimmed eyebrows and ledes per page key, and their translations.
	 *
	 * @return void
	 */
	public function testThePageHeadsKeepOnlyTrimmedWordsPerPage(): void {
		$shell = new PortalShell();

		$this->assertSame(expected: [], actual: $shell->project(portal: [])['pageHeads']);
		$this->assertSame(
			expected: [
				'inbox' => [
					'eyebrow'      => 'Berichten',
					'lede'         => 'Gesprekken.',
					'translations' => ['en' => ['lede' => 'Conversations.']],
				],
			],
			actual: $shell->project(
				portal: [
					'pageHeads' => [
						'inbox' => ['eyebrow' => ' Berichten ', 'lede' => 'Gesprekken.', 'extra' => 'x', 'translations' => ['en' => ['lede' => 'Conversations.'], 'de' => ['lede' => ' ']]],
						'blank' => ['eyebrow' => ''],
						0       => ['lede' => 'No key.'],
					],
				]
			)['pageHeads']
		);
	}//end testThePageHeadsKeepOnlyTrimmedWordsPerPage()

	/**
	 * A page head keeps its buttons beside the title: action and words
	 * trimmed, a known tone only, and no button without an action or words
	 * (board commonground/PtTickets "Storing melden", "Ticket aanmaken").
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
	 *
	 * @return void
	 */
	public function testThePageHeadsKeepTheirButtonsBesideTheTitle(): void {
		$shell = new PortalShell();

		$this->assertSame(
			expected: [
				'pipelinq:organisationRequests' => [
					'eyebrow' => 'Tickets',
					'actions' => [
						['action' => 'createRequest', 'label' => 'Storing melden', 'labels' => ['en' => 'Report an outage'], 'tone' => 'danger'],
						['action' => 'createRequest', 'label' => 'Ticket aanmaken'],
					],
				],
				'only-buttons'                  => [
					'actions' => [['action' => 'x', 'label' => 'X', 'tone' => 'primary']],
				],
			],
			actual: $shell->project(
				portal: [
					'pageHeads' => [
						'pipelinq:organisationRequests' => [
							'eyebrow' => 'Tickets',
							'actions' => [
								['action' => ' createRequest ', 'label' => 'Storing melden', 'labels' => ['en' => 'Report an outage', 'de' => ' '], 'tone' => 'danger'],
								['action' => 'createRequest', 'label' => 'Ticket aanmaken', 'tone' => 'loud', 'extra' => 'x'],
								['action' => '', 'label' => 'No action'],
								['action' => 'createRequest'],
								'not a button',
							],
						],
						'only-buttons'                  => ['actions' => [['action' => 'x', 'label' => 'X', 'tone' => 'primary']]],
						'no-buttons'                    => ['actions' => 'not a list'],
					],
				]
			)['pageHeads']
		);
	}//end testThePageHeadsKeepTheirButtonsBesideTheTitle()

	/**
	 * A head button keeps an icon that is a Material Design Icons name, and
	 * drops anything else (board conduction/PtTickets: Exporteren, Nieuw ticket).
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-carry-an-icon
	 *
	 * @return void
	 */
	public function testAPageHeadButtonKeepsAnIconName(): void {
		$shell = new PortalShell();

		$this->assertSame(
			expected: [
				'tickets' => [
					'actions' => [
						['action' => 'export', 'label' => 'Exporteren', 'tone' => 'secondary', 'icon' => 'Upload'],
						['action' => 'createRequest', 'label' => 'Nieuw ticket', 'tone' => 'primary', 'icon' => 'Plus'],
						['action' => 'a', 'label' => 'A'],
						['action' => 'b', 'label' => 'B'],
					],
				],
			],
			actual: $shell->project(
				portal: [
					'pageHeads' => [
						'tickets' => [
							'actions' => [
								['action' => 'export', 'label' => 'Exporteren', 'tone' => 'secondary', 'icon' => 'Upload'],
								['action' => 'createRequest', 'label' => 'Nieuw ticket', 'tone' => 'primary', 'icon' => 'Plus'],
								['action' => 'a', 'label' => 'A', 'icon' => '<svg onload=x>'],
								['action' => 'b', 'label' => 'B', 'icon' => ['Plus']],
							],
						],
					],
				]
			)['pageHeads']
		);
	}//end testAPageHeadButtonKeepsAnIconName()

	/**
	 * The own area keeps its trail unless the portal says false.
	 *
	 * @spec openspec/specs/site-navigation/spec.md#requirement-a-portal-may-show-its-own-area-without-a-breadcrumb
	 *
	 * @return void
	 */
	public function testTheOwnAreaKeepsItsTrailUnlessThePortalSaysFalse(): void {
		$shell = new PortalShell();

		$this->assertTrue(condition: $shell->project(portal: [])['ownAreaBreadcrumb']);
		$this->assertTrue(condition: $shell->project(portal: ['ownAreaBreadcrumb' => 0])['ownAreaBreadcrumb']);
		$this->assertFalse(condition: $shell->project(portal: ['ownAreaBreadcrumb' => false])['ownAreaBreadcrumb']);
		// A portal may open its own area at its start (boards conduction/PtSignIn, PtHome); only a true does.
		$this->assertFalse(condition: $shell->project(portal: [])['startsInOwnArea']);
		$this->assertFalse(condition: $shell->project(portal: ['startsInOwnArea' => 1])['startsInOwnArea']);
		$this->assertTrue(condition: $shell->project(portal: ['startsInOwnArea' => true])['startsInOwnArea']);
		// A closed portal has no public start either (closed-portal).
		$this->assertFalse(condition: $shell->project(portal: [])['closed']);
		$this->assertTrue(condition: $shell->project(portal: ['closed' => true])['closed']);
		$this->assertTrue(condition: $shell->project(portal: ['closed' => true])['startsInOwnArea']);
		$this->assertFalse(condition: $shell->project(portal: ['closed' => 'yes'])['closed']);
		// The greeting's wording reaches the site (greeting-punctuation-and-date-case).
		$this->assertTrue(condition: $shell->project(portal: [])['greetingComma']);
		$this->assertTrue(condition: $shell->project(portal: [])['greetingDateCapitalised']);
		$this->assertFalse(condition: $shell->project(portal: ['greetingComma' => false])['greetingComma']);
		$this->assertFalse(condition: $shell->project(portal: ['greetingDateCapitalised' => false])['greetingDateCapitalised']);
	}//end testTheOwnAreaKeepsItsTrailUnlessThePortalSaysFalse()

	/**
	 * A portal may greet by salutation and name the previous sign-in; unset, neither.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-greet-by-salutation-and-name-the-previous-sign-in
	 *
	 * @return void
	 */
	public function testTheGreetingMayUseTheSalutationAndThePreviousSignIn(): void {
		$shell = new PortalShell();

		$this->assertFalse(condition: $shell->project(portal: [])['greetingSalutation']);
		$this->assertFalse(condition: $shell->project(portal: ['greetingSalutation' => 'yes'])['greetingSalutation']);
		$this->assertTrue(condition: $shell->project(portal: ['greetingSalutation' => true])['greetingSalutation']);
		$this->assertSame(expected: 'today', actual: $shell->project(portal: [])['greetingDateLine']);
		$this->assertSame(expected: 'today', actual: $shell->project(portal: ['greetingDateLine' => 'tomorrow'])['greetingDateLine']);
		$this->assertSame(expected: 'lastLogin', actual: $shell->project(portal: ['greetingDateLine' => 'lastLogin'])['greetingDateLine']);
	}//end testTheGreetingMayUseTheSalutationAndThePreviousSignIn()

	/**
	 * The greeting line's bold values and the organisation button reach the site, cleaned.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-name-the-organisation-under-the-greeting
	 *
	 * @return void
	 */
	public function testTheGreetingCarriesItsBoldValuesAndOrganisationButton(): void {
		$shell = new PortalShell();
		$empty = $shell->project(portal: []);

		$this->assertSame(expected: [], actual: $empty['greetingLineStrong']);
		$this->assertNull(actual: $empty['greetingOrganisation']);

		$out = $shell->project(portal: [
			'greetingLineStrong'   => ['organisationName', 'organisationName', 'not a name', 7],
			'greetingOrganisation' => [
				'label'  => 'Organisatie: {organisationName}, eigenaar',
				'labels' => ['en' => 'Organisation: {organisationName}, owner'],
				'route'  => '/mijn/details',
			],
		]);
		$this->assertSame(expected: ['organisationName'], actual: $out['greetingLineStrong']);
		$this->assertSame(
			expected: [
				'label'  => 'Organisatie: {organisationName}, eigenaar',
				'route'  => '/mijn/details',
				'labels' => ['en' => 'Organisation: {organisationName}, owner'],
			],
			actual: $out['greetingOrganisation']
		);
		$this->assertNull(actual: $shell->project(portal: ['greetingOrganisation' => ['label' => 'X', 'route' => 'https://example.org']])['greetingOrganisation']);
	}//end testTheGreetingCarriesItsBoldValuesAndOrganisationButton()

	/**
	 * The sentence under My details is trimmed text, per language only with a language code.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-sentence-under-my-details
	 *
	 * @return void
	 */
	public function testTheDetailsIntroIsTextPerLanguage(): void {
		$shell = new PortalShell();
		$out   = $shell->project(portal: ['detailsIntro' => '  Zo kennen wij je. ', 'detailsIntros' => ['en' => 'This is how we know you.', 'x y' => 'no', 'de' => ['x']]]);

		$this->assertSame(expected: 'Zo kennen wij je.', actual: $out['detailsIntro']);
		$this->assertSame(expected: ['en' => 'This is how we know you.'], actual: $out['detailsIntros']);
		$this->assertSame(expected: '', actual: $shell->project(portal: [])['detailsIntro']);
	}//end testTheDetailsIntroIsTextPerLanguage()

	/**
	 * The own area's label is trimmed text, per language only with a language code.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
	 *
	 * @return void
	 */
	public function testTheAccountLabelIsTextPerLanguage(): void {
		$shell = new PortalShell();
		$out   = $shell->project(portal: ['accountLabel' => ' Inloggen ', 'accountLabels' => ['en' => 'Log in', 'x y' => 'no', 'de' => ['x']]]);

		$this->assertSame(expected: 'Inloggen', actual: $out['accountLabel']);
		$this->assertSame(expected: ['en' => 'Log in'], actual: $out['accountLabels']);
		$this->assertSame(expected: [], actual: $shell->project(portal: [])['accountLabels']);
	}//end testTheAccountLabelIsTextPerLanguage()

	/**
	 * The kinds My details sums up are known kinds only, each once, in the portal's order.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
	 *
	 * @return void
	 */
	public function testTheDetailsNoticesAreKnownKindsOnce(): void {
		$shell = new PortalShell();

		$out   = $shell->project(portal: ['detailsNotices' => ['message.created', 'sms', 'news', 'message.created', 3]]);

		$this->assertSame(expected: ['message.created', 'news'], actual: $out['detailsNotices']);
		$this->assertSame(expected: [], actual: $shell->project(portal: ['detailsNotices' => ['a' => 'news']])['detailsNotices']);
		$this->assertSame(expected: [], actual: $shell->project(portal: ['detailsNotices' => 'news'])['detailsNotices']);
		$this->assertSame(expected: [], actual: $shell->project(portal: [])['detailsNotices']);
	}//end testTheDetailsNoticesAreKnownKindsOnce()

	/**
	 * @spec openspec/changes/archive/2026-11-29-site-breadcrumb-follows-the-school-boards/specs/site-look/spec.md#requirement-a-portal-chooses-the-words-of-the-last-crumb
	 */
	public function testTheBreadcrumbWordsAreThePortalsChoiceElseTheMenus(): void {
		$shell = new PortalShell();

		$this->assertSame('menu', $shell->breadcrumb(portal: []));
		$this->assertSame('menu', $shell->breadcrumb(portal: ['breadcrumb' => 'title']));
		$this->assertSame('menu', $shell->breadcrumb(portal: ['breadcrumb' => ['page']]));
		$this->assertSame('page', $shell->breadcrumb(portal: ['breadcrumb' => 'page']));
		$this->assertSame('page', $shell->project(portal: ['breadcrumb' => 'page'])['breadcrumb']);
		$this->assertSame('menu', $shell->project(portal: [])['breadcrumb']);
	}//end testTheBreadcrumbWordsAreThePortalsChoiceElseTheMenus()

	public function testTheRegisterDestinationIsServedOnlyWhenDeclared(): void {
		$shell = new PortalShell();

		$this->assertSame(['modes' => ['digid']], $shell->authentication(portal: ['authentication' => ['modes' => ['digid'], 'register' => '  ']]));
		$this->assertSame(
			['modes' => ['digid'], 'register' => '/registreren', 'registerLabel' => 'Account maken'],
			$shell->authentication(portal: ['authentication' => ['modes' => ['digid'], 'register' => '/registreren', 'registerLabel' => 'Account maken', 'oidc' => ['issuer' => 'https://idp.example']]])
		);
		$this->assertSame(['modes' => ['public']], $shell->authentication(portal: []));
	}//end testTheRegisterDestinationIsServedOnlyWhenDeclared()

	public function testAFooterLinkWithoutADestinationOrLabelIsDropped(): void {
		$footer = (new PortalFooter())->project(portal: ['footer' => [
			'description' => ' Eén loket voor de gemeente ',
			'socials'     => [
				['label' => 'Mastodon', 'href' => 'https://social.example/@gemeente', 'icon' => 'mastodon', 'style' => 'x'],
				['label' => 'LinkedIn'],
				['href' => 'https://linkedin.example'],
				['label' => 'Script', 'href' => 'javascript:alert(1)'],
				'not an entry',
			],
			'legalLinks'  => [['label' => 'Privacy', 'href' => '/privacy'], ['label' => 'Elders', 'href' => '//evil.example']],
			'badges'      => [['label' => 'ISO 27001', 'href' => 'https://cert.example/27001'], ['label' => 'ISO 9001', 'href' => '']],
			'secret'      => 'not served',
		]]);

		$this->assertSame(
			[
				'description' => 'Eén loket voor de gemeente',
				'colophon'    => '',
				'socials'     => [['label' => 'Mastodon', 'href' => 'https://social.example/@gemeente', 'icon' => 'mastodon']],
				'legalLinks'  => [['label' => 'Privacy', 'href' => '/privacy']],
				'badges'      => [['label' => 'ISO 27001', 'href' => 'https://cert.example/27001']],
				'cta'         => null,
				'contact'     => null,
			],
			$footer
		);
	}//end testAFooterLinkWithoutADestinationOrLabelIsDropped()

	public function testAPortalWithoutAFooterServesTheEmptyShape(): void {
		$this->assertSame(
			['description' => '', 'colophon' => '', 'socials' => [], 'legalLinks' => [], 'badges' => [], 'cta' => null, 'contact' => null],
			(new PortalFooter())->project(portal: ['footer' => 'broken'])
		);
	}//end testAPortalWithoutAFooterServesTheEmptyShape()

	/**
	 * A light footer without its brand column is served as authored; any other value is not served.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-stand-its-footer-on-a-light-ground-with-only-its-menu-columns
	 */
	public function testAFooterServesItsLightGroundAndAHiddenBrandColumn(): void {
		$footer = (new PortalFooter())->project(portal: ['footer' => ['ground' => 'light', 'brandColumn' => false, 'translations' => ['en' => ['colophon' => 'Example.']]]]);
		$this->assertSame(expected: 'light', actual: $footer['ground']);
		$this->assertFalse(condition: $footer['brandColumn']);
		$this->assertArrayNotHasKey(key: 'ground', array: $footer['translations']['en']);

		$plain = (new PortalFooter())->project(portal: ['footer' => ['ground' => 'brand', 'brandColumn' => true]]);
		$this->assertArrayNotHasKey(key: 'ground', array: $plain);
		$this->assertArrayNotHasKey(key: 'brandColumn', array: $plain);

		$odd = (new PortalFooter())->project(portal: ['footer' => ['ground' => 'purple', 'brandColumn' => 'no']]);
		$this->assertArrayNotHasKey(key: 'ground', array: $odd);
		$this->assertArrayNotHasKey(key: 'brandColumn', array: $odd);
	}//end testAFooterServesItsLightGroundAndAHiddenBrandColumn()

	/**
	 * A footer drawn as one row is served as authored, the same in every language; any other layout is not served.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-draw-its-footer-as-one-light-row
	 */
	public function testAFooterServesItsBarLayout(): void {
		$footer = (new PortalFooter())->project(portal: ['footer' => ['layout' => 'bar', 'translations' => ['en' => ['colophon' => 'Example.']]]]);
		$this->assertSame(expected: 'bar', actual: $footer['layout']);
		$this->assertArrayNotHasKey(key: 'layout', array: $footer['translations']['en']);

		$columns = (new PortalFooter())->project(portal: ['footer' => ['layout' => 'columns']]);
		$this->assertArrayNotHasKey(key: 'layout', array: $columns);

		$odd = (new PortalFooter())->project(portal: ['footer' => ['layout' => 'stack']]);
		$this->assertArrayNotHasKey(key: 'layout', array: $odd);
	}//end testAFooterServesItsBarLayout()

	public function testThePortalsRegionsKeepAPresentEmptyKeyAndDropStyling(): void {
		$regions = (new PortalShell())->regions(portal: ['regions' => [
			'footer'  => [],
			'hero'    => [['widgetKey' => 'hero', 'props' => ['title' => 'Welkom', 'style' => 'position:absolute', 'class' => 'evil']]],
			'sidebar' => [['widgetKey' => 'markdown']],
		]]);

		$this->assertSame(['hero', 'footer'], array_keys($regions));
		$this->assertSame([], $regions['footer'], 'a portal leaves its footer out on purpose');
		$this->assertSame(['title' => 'Welkom'], $regions['hero'][0]['props']);
		$this->assertSame('hero', $regions['hero'][0]['slot']);
		$this->assertSame(
			['id' => 'hero-0', 'gridX' => 0, 'gridY' => 0, 'gridWidth' => 12, 'gridHeight' => 1],
			array_intersect_key($regions['hero'][0], array_flip(['id', 'gridX', 'gridY', 'gridWidth', 'gridHeight'])),
			'a widget without a grid cell is one full-width row at its place in the region'
		);
		$this->assertSame([], (new PortalShell())->regions(portal: ['regions' => 'broken']));
	}//end testThePortalsRegionsKeepAPresentEmptyKeyAndDropStyling()


	/**
	 * A footer translation is written over the site's own footer and projected the same way.
	 *
	 * @return void
	 */
	public function testAFooterTranslationIsWrittenOverTheSitesOwn(): void {
		$footer = (new PortalFooter())->project(
			portal: [
				'footer' => [
					'description'  => 'Heeft u een vraag?',
					'colophon'     => 'Een voorbeeldgemeente.',
					'cta'          => ['label' => 'Contact', 'href' => '/contact'],
					'translations' => [
						'en'    => [
							'description' => 'Do you have a question?',
							'cta'         => ['label' => 'Contact and opening hours', 'href' => 'javascript:x'],
						],
						'en-GB' => ['colophon' => 'An example municipality.'],
						'eng'   => ['colophon' => 'x'],
						'de'    => 'x',
					],
				],
			]
		);

		$this->assertSame(expected: ['en', 'en-GB'], actual: array_keys(array: $footer['translations']));
		$this->assertSame(expected: 'Do you have a question?', actual: $footer['translations']['en']['description']);
		$this->assertSame(expected: 'Een voorbeeldgemeente.', actual: $footer['translations']['en']['colophon']);
		$this->assertNull(actual: $footer['translations']['en']['cta']);
		$this->assertSame(expected: ['label' => 'Contact', 'href' => '/contact'], actual: $footer['cta']);
		$this->assertSame(expected: 'An example municipality.', actual: $footer['translations']['en-GB']['colophon']);
		$this->assertArrayNotHasKey(key: 'translations', array: (new PortalFooter())->project(portal: ['footer' => ['translations' => []]]));
	}//end testAFooterTranslationIsWrittenOverTheSitesOwn()


	/**
	 * A translated button label keeps the site's address.
	 *
	 * @return void
	 */
	public function testATranslatedFooterButtonKeepsTheSitesAddress(): void {
		$footer = (new PortalFooter())->project(
			portal: ['footer' => ['cta' => ['label' => 'Contact', 'href' => '/contact'], 'translations' => ['en' => ['cta' => ['label' => 'Contact us']]]]]
		);

		$this->assertSame(expected: ['label' => 'Contact us', 'href' => '/contact'], actual: $footer['translations']['en']['cta']);
	}//end testATranslatedFooterButtonKeepsTheSitesAddress()
	/**
	 * Malformed authored values fall back to the empty shape instead of
	 * failing: a cases layout, a header search, a contact line, widget props
	 * and a list of footer links that are not arrays.
	 *
	 * @return void
	 */
	public function testMalformedAuthoredValuesFallBackToTheEmptyShape(): void {
		$shell = new PortalShell();

		$this->assertSame([], $shell->project(portal: ['myCases' => 'rows'])['myCases']);
		$this->assertSame(['display' => 'folders'], $shell->project(portal: ['myCases' => ['display' => 'folders']])['myCases']);
		$this->assertSame(
			['enabled' => false, 'label' => '', 'placeholder' => '', 'route' => '/zoeken'],
			$shell->headerSearch(portal: ['headerSearch' => 'yes'])
		);

		$footer = (new PortalFooter())->project(portal: ['footer' => [
			'socials' => 'not a list',
			'contact' => ['title' => 'Contact', 'lines' => ['a bare string', ['text' => 'Wilgenlaan 12']]],
		]]);
		$this->assertSame([], $footer['socials']);
		$this->assertSame([['text' => 'Wilgenlaan 12']], $footer['contact']['lines']);

		$regions = $shell->regions(portal: ['regions' => ['hero' => [['widgetKey' => 'hero', 'props' => 'x']]]]);
		$this->assertSame([], $regions['hero'][0]['props']);
		$this->assertSame('hero-0', $regions['hero'][0]['id']);
	}//end testMalformedAuthoredValuesFallBackToTheEmptyShape()
}//end class
