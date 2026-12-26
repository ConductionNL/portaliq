<?php

/**
 * The citizen portal of La Frankendesk's example (site mijn-lindenmark): the
 * portal is Mijn Lindenmark in the frankendesk set, open to visitors, its start
 * page draws board frankendesk/PtStart in nl and en, and every page says or
 * links to the statement that the republic and its ministry are fictional.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @spec openspec/changes/example-site-mijn-lindenmark/specs/example-site/spec.md#requirement-portaliq-ships-a-citizen-portal-example-site-for-la-frankendesk-req-exs-ml-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use OCA\Portaliq\Service\PortalTokenCss;
use PHPUnit\Framework\TestCase;

/**
 * Site of La Frankendesk's example.
 */
class MijnLindenmarkSiteTest extends TestCase {

	/**
	 * Read the shipped site.
	 *
	 * @return array<string, mixed>
	 */
	private function site(): array {
		$data = json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/sites/mijn-lindenmark.json'), true);
		$this->assertIsArray(actual: $data);

		return $data;
	}//end site()

	/**
	 * The start page of one language.
	 *
	 * @param string $locale The language.
	 *
	 * @return array<string, mixed>
	 */
	private function home(string $locale): array {
		foreach ($this->site()['pages'] as $page) {
			if ($page['route'] === '/' && $page['locale'] === $locale) {
				return $page;
			}
		}

		$this->fail(message: 'no start page in '.$locale);
	}//end home()

	/**
	 * The portal is Mijn Lindenmark, in the frankendesk set, open to visitors.
	 *
	 * @return void
	 */
	public function testThePortalIsLaFrankendesksCitizenPortal(): void {
		$site   = $this->site();
		$portal = $site['portal'];

		$this->assertSame(expected: 'mijn-lindenmark', actual: $site['id']);
		$this->assertSame(expected: 'mijn-lindenmark', actual: $portal['slug']);
		$this->assertSame(expected: 'Mijn Lindenmark', actual: $portal['title']);
		$this->assertSame(expected: 'frankendesk', actual: $portal['theme']);
		$this->assertTrue(condition: $portal['bindsDefaultOrganisation']);
		// Board frankendesk/PtHeader: NL, EN, FR and DE (site-french-and-german REQ-SFG-004).
		$this->assertSame(expected: ['nl', 'en', 'fr', 'de'], actual: $portal['locales']);
		$this->assertSame(expected: 'codes', actual: $portal['languageSwitch']);
		$this->assertContains(needle: 'public', haystack: $portal['authentication']['modes']);
		// Board PtStart: the European digital identity and the account at the ministry.
		$this->assertContains(needle: 'eidas', haystack: $portal['authentication']['modes']);
		$this->assertContains(needle: 'oidc', haystack: $portal['authentication']['modes']);
		$this->assertFileExists(filename: __DIR__.'/../../../img/'.$portal['logoAsset']);
		$this->assertStringContainsString(needle: 'bestaan niet', haystack: $portal['footer']['colophon']);
		$this->assertStringContainsString(needle: 'do not exist', haystack: $portal['footer']['translations']['en']['colophon']);
		$this->assertStringContainsString(needle: "n'existent pas", haystack: $portal['footer']['translations']['fr']['colophon']);
		$this->assertStringContainsString(needle: 'gibt es nicht', haystack: $portal['footer']['translations']['de']['colophon']);
		$signIn = $portal['authentication']['translations'];
		$this->assertSame(expected: 'Se connecter avec votre compte', actual: $signIn['fr']['modeLabels']['oidc']['button']);
		$this->assertSame(expected: 'Mit Ihrem Konto anmelden', actual: $signIn['de']['modeLabels']['oidc']['button']);
		$subtitle = $portal['regions']['header'][0]['props']['subtitle'];
		$this->assertSame(expected: ['nl', 'en', 'fr', 'de'], actual: array_keys($subtitle));
	}//end testThePortalIsLaFrankendesksCitizenPortal()

	/**
	 * The start page asks what the visitor needs, offers the sign-in card and
	 * the six most used services, in both languages.
	 *
	 * @return void
	 */
	public function testTheStartPageFollowsTheBoard(): void {
		$questions = [
			'nl' => 'Wat heeft u nodig?',
			'en' => 'What do you need?',
			'fr' => 'De quoi avez-vous besoin ?',
			'de' => 'Was brauchen Sie?',
		];
		foreach ($questions as $locale => $question) {
			$widgets = $this->home(locale: $locale)['body']['widgets'];
			$keys    = array_column($widgets, 'widgetKey');

			$this->assertSame(expected: 'hero', actual: $keys[0]);
			$this->assertSame(expected: $question, actual: $widgets[0]['props']['title']);
			$this->assertTrue(condition: $widgets[0]['props']['search']);
			// The sign-in card stands beside the search, on the hero's aside.
			$this->assertSame(expected: 'nlSignIn', actual: $widgets[0]['props']['aside']['widgetKey']);
			$this->assertSame(expected: 'card', actual: $widgets[0]['props']['aside']['props']['display']);

			$cards = array_filter($widgets, static fn (array $widget): bool => $widget['widgetKey'] === 'nlLinkList'
				&& ($widget['props']['display'] ?? '') === 'card');
			$this->assertCount(expectedCount: 6, haystack: $cards);
		}

		// The search's quick links read in each page's language, none left in another (T05).
		$popular = [];
		foreach (array_keys($questions) as $locale) {
			$popular[$locale] = array_column($this->home(locale: $locale)['body']['widgets'][0]['props']['popularLinks'], 'label');
		}

		$this->assertSame(expected: ['déclarer un déménagement', 'passeport', 'extrait', 'déclarer une naissance'], actual: $popular['fr']);
		$this->assertSame(expected: ['Umzug melden', 'Reisepass', 'Auszug', 'Geburt anzeigen'], actual: $popular['de']);
	}//end testTheStartPageFollowsTheBoard()

	/**
	 * The signed-in overview greets with a new application, then lists what needs the
	 * resident's action, her cases and her new messages, as board PtOverview draws it.
	 *
	 * @return void
	 */
	public function testTheOverviewFollowsTheBoard(): void {
		$portal = $this->site()['portal'];
		$this->assertSame(expected: '/diensten', actual: $portal['greetingActions'][0]['route']);

		$isShown = static fn (array $b): bool => ($b['hidden'] ?? false) === false && isset($b['order']) === true;
		$shown   = array_values(array_filter($portal['blockLayout'], $isShown));
		usort($shown, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
		$this->assertSame(expected: ['Vraagt uw actie', 'Mijn zaken', 'Nieuwe berichten'], actual: array_column($shown, 'label'));
		$english = array_map(static fn (array $b): string => $b['labels']['en'], $shown);
		$this->assertSame(expected: ['Needs your action', 'My cases', 'New messages'], actual: $english);

		$hidden = array_filter($portal['blockLayout'], static fn (array $b): bool => ($b['hidden'] ?? false) === true);
		$this->assertSame(expected: ['cta', 'inbox'], actual: array_values(array_column($hidden, 'type')));
	}//end testTheOverviewFollowsTheBoard()

	/**
	 * A case page heads with its number and day submitted and offers a message; the side
	 * column says what to expect and who handles the case, and on the overview for whom the
	 * resident acts and how to reach a person.
	 *
	 * @return void
	 */
	public function testTheCasePageAndSideColumnFollowTheBoards(): void {
		$portal = $this->site()['portal'];
		$head   = $portal['recordHeads'][0];
		$this->assertSame(expected: 'Zaaknummer {identifier} · ingediend op {startDate}', actual: $head['meta']);
		$this->assertSame(expected: 'replyToMessage', actual: $head['buttons'][0]['action']);

		$titles = array_column($portal['blockNotes'], 'title');
		$this->assertSame(expected: ['Wat u van ons mag verwachten', 'Wie behandelt uw zaak', 'Handelend voor', 'Liever een mens?'], actual: $titles);
		foreach ($portal['blockNotes'] as $note) {
			$this->assertSame(expected: 'aside', actual: $note['place'], message: $note['title']);
			$this->assertNotEmpty(actual: $note['translations']['en']['title'], message: $note['title']);
		}
	}//end testTheCasePageAndSideColumnFollowTheBoards()

	/**
	 * Signed in, the menu and the acting-for chooser stand in the header in board PtHeader's
	 * order, without the reports section no Lindenmark board draws.
	 *
	 * @return void
	 */
	public function testTheMenuStandsInTheHeaderAsPtHeaderDraws(): void {
		$menu = $this->site()['portal']['residentMenu'];
		$this->assertTrue(condition: $menu['inHeader']);
		$titles = array_column($menu['groups'], 'title');
		$this->assertSame(expected: ['Overzicht', 'Mijn zaken', 'Berichten', 'Documenten', 'Mijn gegevens'], actual: $titles);
		// Dossiq's documents page keeps out of every other portal's menu; this one names it.
		$this->assertSame(expected: ['dossiq:mijnDocumenten'], actual: $menu['groups'][3]['items']);
		$this->assertContains(needle: 'portaliq:meldingen', haystack: $menu['leaveOut']);
		// Board PtHeader's 'Handelend voor': the chooser beside the resident's name.
		$this->assertTrue(condition: $menu['actingForInHeader']);
	}//end testTheMenuStandsInTheHeaderAsPtHeaderDraws()

	/**
	 * Every page ships in nl, en, fr and de, under the same route, and every
	 * language's menus offer the four languages.
	 *
	 * @return void
	 */
	public function testEveryPageShipsInEveryLanguage(): void {
		$routes = ['nl' => [], 'en' => [], 'fr' => [], 'de' => []];
		foreach ($this->site()['pages'] as $page) {
			$routes[$page['locale']][] = $page['route'];
		}

		foreach (array_keys($routes) as $locale) {
			sort($routes[$locale]);
			$this->assertSame(expected: $routes['nl'], actual: $routes[$locale], message: $locale);
		}

		// 17, plus three services board frankendesk/PtCatalogue lists: Vestigen vanuit het
		// buitenland, Briefadres aanvragen, Document kwijt of gestolen.
		$this->assertCount(expectedCount: 20, haystack: $routes['nl']);

		$menus = [];
		foreach ($this->site()['menus'] as $menu) {
			$menus[$menu['locale']][] = $menu;
			$links = array_column($menu['items'], 'link');
			if (in_array(needle: '?lang=nl', haystack: $links, strict: true) === true) {
				$this->assertSame(expected: ['?lang=nl', '?lang=en', '?lang=fr', '?lang=de'], actual: $links);
			}
		}

		$this->assertSame(expected: ['nl', 'en', 'fr', 'de'], actual: array_keys($menus));
		foreach ($menus as $locale => $list) {
			$this->assertCount(expectedCount: 3, haystack: $list, message: $locale);
		}
	}//end testEveryPageShipsInEveryLanguage()
	/**
	 * The hero band is white, as board frankendesk/PtStart draws it: the portal
	 * sets the theme layer's knob, and the token filter keeps it in the page's
	 * style.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-the-sign-in-card-may-stand-beside-the-hero-and-a-portal-may-set-the-theme-layers-knobs-req-exs-ml-003
	 */
	public function testTheHeroBandIsWhiteAsPtStartDrawsIt(): void {
		$tokens = $this->site()['portal']['tokens'];
		$this->assertSame(expected: '#ffffff', actual: ($tokens['--thematiq-hero-background-color'] ?? null));

		$css = (new PortalTokenCss())->css(tokens: $tokens);
		$this->assertStringContainsString(needle: '--thematiq-hero-background-color:#ffffff', haystack: $css);
	}//end testTheHeroBandIsWhiteAsPtStartDrawsIt()
}//end class
