<?php

/**
 * The public projection of a portal's shell: header shape, footer and regions.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use OCA\Portaliq\Service\PortalRegionResolver;
use stdClass;

/**
 * Chosen fields of the portal record, projected onto named keys.
 *
 * The portal record is not anonymously readable; the content API serves a
 * curated projection of it. This class decides the shell part of that
 * projection, so nothing the record holds reaches the public by accident.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- The total is the sum of small private steps; each method stays under the method thresholds.
 */
class PortalShell {

	/**
	 * The notice kinds a resident chooses for (portal-notifications-and-preferences).
	 */
	private const NOTICE_KINDS = ['case.updated', 'message.created', 'news'];

	/**
	 * The header shapes a portal may choose. The first is the default.
	 */
	public const HEADER_VARIANTS = ['double', 'single', 'emblem'];

	/**
	 * How the header names the portal's languages; the first is the default.
	 *
	 * @var list<string>
	 */
	public const LANGUAGE_SWITCHES = ['names', 'codes'];

	/**
	 * The words a breadcrumb may name the page on screen by. The first is the default.
	 */
	public const BREADCRUMB_WORDS = ['menu', 'page'];


	/**
	 * Constructor.
	 *
	 * @param PortalRegionResolver  $regions         The closed list of regions.
	 * @param PortalSignInText      $signInText      The sign-in page's text.
	 * @param PortalResidentMenu    $residentMenu    The resident menu's card label, groups and left-out items.
	 * @param PortalHelp            $help            The help details and section help texts.
	 * @param PortalGreetingActions $greetingActions The buttons beside the overview's greeting.
	 * @param PortalFooterOverlay   $footerOverlay   The footer's text per language.
	 * @param PortalTexts           $texts           The portal's own wording of the site's strings.
	 * @param PortalOrganisationCard $organisationCard The company card on the overview.
	 * @param PortalBlockNotes      $blockNotes      The portal's notes under contributed blocks.
	 * @param PortalBlockLayout     $blockLayout     The portal's layout of contributed blocks.
	 * @param PortalDetailsCards    $detailsCards    The portal's own cards at the end of My details.
	 */
	public function __construct(
		private readonly PortalRegionResolver $regions=new PortalRegionResolver(),
		private readonly PortalSignInText $signInText=new PortalSignInText(),
		private readonly PortalResidentMenu $residentMenu=new PortalResidentMenu(),
		private readonly PortalHelp $help=new PortalHelp(),
		private readonly PortalGreetingActions $greetingActions=new PortalGreetingActions(),
		private readonly PortalFooterOverlay $footerOverlay=new PortalFooterOverlay(),
		private readonly PortalTexts $texts=new PortalTexts(),
		private readonly PortalOrganisationCard $organisationCard=new PortalOrganisationCard(),
		private readonly PortalBlockNotes $blockNotes=new PortalBlockNotes(),
		private readonly PortalBlockLayout $blockLayout=new PortalBlockLayout(),
		private readonly PortalDetailsCards $detailsCards=new PortalDetailsCards(),
	) {
	}//end __construct()

	/**
	 * Every shell field the public site contract serves.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `authentication`, `headerVariant`, `headerSearch`, `accountLabel`, `greetingLine`,
	 *                              `breadcrumb`, `residentMenu`, `footer` and `regions`.
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-menu-may-open-with-whom-the-resident-acts-for
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
	 * @spec openspec/changes/archive/2026-11-29-site-breadcrumb-follows-the-school-boards/specs/site-look/spec.md#requirement-a-portal-chooses-the-words-of-the-last-crumb
	 */
	public function project(array $portal): array {
		return [
			'authentication' => $this->authentication(portal: $portal),
			'headerVariant'  => $this->headerVariant(portal: $portal),
			// Names or short codes in the header's language switch (site-french-and-german T05).
			'languageSwitch' => $this->languageSwitch(portal: $portal),
			// Filter chips above the messages (board zuidwaard/PtMessages).
			'inboxTabs'      => (($portal['inboxTabs'] ?? false) === true),
			// Sender and record on one line under the text (board warmtepompacademie/Berichten).
			'inboxFromLine'  => (($portal['inboxFromLine'] ?? false) === true),
			// The messages as a list beside the open message (board kvk/PtMessages); null keeps the cards.
			'inboxSplit'     => $this->inboxSplit(split: ($portal['inboxSplit'] ?? null)),
			'headerSearch'   => $this->headerSearch(portal: $portal),
			'accountLabel'   => $this->text(value: ($portal['accountLabel'] ?? '')),
			// That label in the site's other languages (board kvk/PtStart: "Inloggen", "Log in").
			'accountLabels'  => $this->greetingLines(lines: ($portal['accountLabels'] ?? null)),
			// The line under the overview's greeting, with the company's claims as {placeholders}
			// (greeting-line-names-the-account); the site fills it from the session.
			'greetingLine'   => mb_substr($this->text(value: ($portal['greetingLine'] ?? '')), 0, 300),
			// That line in the site's other languages (greeting-line-in-the-page-language).
			'greetingLines'  => $this->greetingLines(lines: ($portal['greetingLines'] ?? null)),
			// The sentence under the heading of My details, per language (board zuidwaard/PtAccount).
			'detailsIntro'   => mb_substr($this->text(value: ($portal['detailsIntro'] ?? '')), 0, 300),
			'detailsIntros'  => $this->greetingLines(lines: ($portal['detailsIntros'] ?? null)),
			// The portal's own cards at the end of My details, such as privacy (board zuidwaard/PtAccount).
			'detailsCards'   => $this->detailsCards->project(cards: ($portal['detailsCards'] ?? null)),
			// My details drawn from the account's linked record (board kvk/PtCompany); null keeps the page as it is.
			'detailsRecord'  => self::plainTree(value: ($portal['detailsRecord'] ?? null), depth: 0),
			// The notice kinds My details sums up in one line (board zuidwaard/PtAccount: Berichten en meldingen).
			'detailsNotices' => $this->detailsNotices(notices: ($portal['detailsNotices'] ?? null)),
			// The buttons beside that greeting (greeting-actions-from-the-portal).
			'greetingActions' => $this->greetingActions->project(actions: ($portal['greetingActions'] ?? null)),
			// How the greeting and its date are written (greeting-punctuation-and-date-case, board kvk/PtHome).
			'greetingComma'  => (($portal['greetingComma'] ?? true) !== false),
			'greetingDateCapitalised' => (($portal['greetingDateCapitalised'] ?? true) !== false),
			// Greet by the session's salutation and name the previous sign-in over it
			// (board rijkshuisstijl/PtOverview: 'Laatst ingelogd op ...', 'Welkom, mevrouw Van Dam').
			'greetingSalutation' => (($portal['greetingSalutation'] ?? false) === true),
			'greetingDateLine' => match ($portal['greetingDateLine'] ?? '') {
				'lastLogin' => 'lastLogin',
				default     => 'today',
			},
			// The line's values in bold and the organisation button under it
			// (greeting-intro-and-organisation-chooser, board kvk/PtHome).
			'greetingLineStrong' => $this->placeholderNames(names: ($portal['greetingLineStrong'] ?? null)),
			'greetingOrganisation' => ($this->greetingActions->project(actions: [($portal['greetingOrganisation'] ?? null)])[0] ?? null),
			// The counted sentence after that line, counted by the site over the overview's cases.
			'greetingCounts' => (new PortalGreetingCounts())->project(counts: ($portal['greetingCounts'] ?? null)),
			// The company's facts on the overview, filled from the session (example-site-mijn-kvk T03).
			'organisationCard' => $this->organisationCard->project(card: ($portal['organisationCard'] ?? null)),
			// The facts the company checks, each with its change link, and the side column's own blocks
			// (overview-facts-check-and-aside, board kvk/PtHome).
			'factsCheck'     => $this->organisationCard->project(card: ($portal['factsCheck'] ?? null)),
			'overviewAside'  => (new PortalOverviewAside())->project(blocks: ($portal['overviewAside'] ?? null)),
			// The portal's own notes under a block an app contributes (an offer, a contract).
			'blockNotes'     => $this->blockNotes->project(notes: ($portal['blockNotes'] ?? null)),
			'blockLayout'    => $this->blockLayout->project(layout: ($portal['blockLayout'] ?? null)),
			// The portal's own overview on /mijn: greeting band, figures and app blocks (portal-declared-overview).
			'overview'       => (new PortalOverview())->project(overview: ($portal['overview'] ?? null)),
			// The portal's own head over an open record: status badge, meta line, intro.
			'recordHeads'    => (new PortalRecordHeads())->project(heads: ($portal['recordHeads'] ?? null)),
			'breadcrumb'     => $this->breadcrumb(portal: $portal),
			// The own area without a trail (boards kvk/PtHome and the other Mijn KVK pages).
			'ownAreaBreadcrumb' => (($portal['ownAreaBreadcrumb'] ?? true) !== false),
			// The portal's eyebrow and lede around an own-area page's title (boards conduction/PtDocuments, PtMessages).
			'pageHeads'      => $this->pageHeads(heads: ($portal['pageHeads'] ?? null)),
			// The bell, help button and account menu of a signed-in header (boards conduction/PtHeader).
			'headerTools'    => $this->headerTools(tools: ($portal['headerTools'] ?? null)),
			'residentMenu'   => $this->residentMenu->project(portal: $portal),
			// How Mijn zaken draws its list (zuiddrecht-resident-pages-match-the-boards).
			'myCases'        => $this->myCases(portal: $portal),
			'footer'         => $this->footer(portal: $portal),
			'regions'        => $this->publicRegions(portal: $portal),
			// The portal's help for its forms and for each part of Mijn omgeving
			// (help-texts-and-form-help).
			'help'           => $this->help->details(help: ($portal['help'] ?? null)),
			'sectionHelp'    => $this->help->sections(sections: ($portal['sectionHelp'] ?? null)),
			// The portal's own words for the site's strings, per language (a je-portal's "je").
			'texts'          => $this->texts->project(texts: ($portal['texts'] ?? null)),
		];
	}//end project()

	/**
	 * How Mijn zaken draws its list: `{display: rows}` or `{display: folders}`
	 * when the portal says so, else [] (zuiddrecht-resident-pages-match-the-boards).
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
	 */
	private function myCases(array $portal): array {
		$cases = $portal['myCases'] ?? [];
		if (is_array($cases) === false) {
			return [];
		}

		$display = ($cases['display'] ?? null);
		if (in_array($display, ['rows', 'folders'], true) === true) {
			return ['display' => $display];
		}

		return [];
	}//end myCases()

	/**
	 * The search box in the header: whether it shows (a declared box shows
	 * unless `enabled` is false), its accessible name, its hint and the
	 * portal's search page. A route that is not an in-site path falls back to
	 * `/zoeken`, the page the hero search has always opened.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array{enabled: bool, label: string, placeholder: string, route: string} The box.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
	 */
	public function headerSearch(array $portal): array {
		$search = $portal['headerSearch'] ?? [];
		if (is_array($search) === false) {
			$search = [];
		}

		$route = $this->text(value: ($search['route'] ?? ''));
		if (preg_match('#^/(?!/)#', $route) !== 1) {
			$route = '/zoeken';
		}

		// Declared is on: a portal that writes the box wants it, unless it
		// says `enabled: false` (lane L3 declares `label` and `route` only).
		$declared = (is_array($portal['headerSearch'] ?? null) === true && $search !== []);

		return [
			'enabled'     => $declared === true && ($search['enabled'] ?? true) === true,
			'label'       => $this->text(value: ($search['label'] ?? '')),
			'placeholder' => $this->text(value: ($search['placeholder'] ?? '')),
			'route'       => $route,
		];
	}//end headerSearch()

	/**
	 * The words of the breadcrumb's last crumb: the portal's choice when it
	 * is known, else `menu` (site-breadcrumb-follows-the-school-boards).
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return string `menu` or `page`.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-breadcrumb-follows-the-school-boards/specs/site-look/spec.md#requirement-a-portal-chooses-the-words-of-the-last-crumb
	 */
	public function breadcrumb(array $portal): string {
		$chosen = $portal['breadcrumb'] ?? null;
		if (is_string($chosen) === true && in_array($chosen, self::BREADCRUMB_WORDS, true) === true) {
			return $chosen;
		}

		return self::BREADCRUMB_WORDS[0];
	}//end breadcrumb()

	/**
	 * The header variant: the portal's choice when it is known, else `double`.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return string `double`, `single` or `emblem`.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
	 */
	public function headerVariant(array $portal): string {
		$chosen = $portal['headerVariant'] ?? null;
		if (is_string($chosen) === true && in_array($chosen, self::HEADER_VARIANTS, true) === true) {
			return $chosen;
		}

		return self::HEADER_VARIANTS[0];
	}//end headerVariant()

	/**
	 * How the header names the portal's languages: the portal's choice when it is known, else `names`.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return string `names` or `codes`.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-mijn-lindenmark-offers-french-and-german-req-sfg-004
	 */
	public function languageSwitch(array $portal): string {
		$chosen = $portal['languageSwitch'] ?? null;
		if (is_string($chosen) === true && in_array($chosen, self::LANGUAGE_SWITCHES, true) === true) {
			return $chosen;
		}

		return self::LANGUAGE_SWITCHES[0];
	}//end languageSwitch()

	/**
	 * The public part of the portal's authentication block.
	 *
	 * The modes, always; the register destination and its label only when the
	 * portal declares them. Provider configuration never leaves the record.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `{modes, register?, registerLabel?}`.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function authentication(array $portal): array {
		$auth   = (array)($portal['authentication'] ?? []);
		$public = ['modes' => array_values((array)($auth['modes'] ?? ['public']))];

		foreach (['register', 'registerLabel'] as $key) {
			$value = trim((string)($auth[$key] ?? ''));
			if ($value !== '') {
				$public[$key] = $value;
			}
		}

		return $public + $this->signInText->project(auth: $auth);
	}//end authentication()

	/**
	 * The portal's footer content, on named keys only.
	 *
	 * A social link, legal link or badge without a label or a followable
	 * destination is dropped: a link that leads nowhere, or names nothing, is
	 * worse than no link.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `{description, colophon, socials, legalLinks, badges, cta, contact, ground?, brandColumn?, layout?, translations?}`;
	 *                              each list holds `{label, href}` entries, `translations` the same parts per language.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	public function footer(array $portal): array {
		$footer = $portal['footer'] ?? [];
		if (is_array($footer) === false) {
			$footer = [];
		}

		$public       = $this->footerParts(footer: $footer) + $this->footerLook(footer: $footer);
		$translations = [];
		foreach ($this->footerOverlay->languages(footer: $footer) as $locale => $merged) {
			$translations[$locale] = $this->footerParts(footer: $merged);
		}

		if ($translations !== []) {
			$public['translations'] = $translations;
		}

		return $public;
	}//end footer()

	/**
	 * How the footer stands on the page, the same in every language: `ground`
	 * only when it is `light`, `brandColumn` only when the portal turned the
	 * brand column off, `layout` only when it is `bar` (one light row, board
	 * conduction/PtFooter). A footer that sets none of them keeps its shape.
	 *
	 * @param array<array-key, mixed> $footer The authored footer.
	 *
	 * @return array<string, mixed> `{ground?: 'light', brandColumn?: false, layout?: 'bar'}`.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-stand-its-footer-on-a-light-ground-with-only-its-menu-columns
	 */
	private function footerLook(array $footer): array {
		$look = [];
		if (($footer['ground'] ?? null) === 'light') {
			$look['ground'] = 'light';
		}

		if (($footer['brandColumn'] ?? null) === false) {
			$look['brandColumn'] = false;
		}

		if (($footer['layout'] ?? null) === 'bar') {
			$look['layout'] = 'bar';
		}

		return $look;
	}//end footerLook()

	/**
	 * One language's footer content, on named keys only.
	 *
	 * @param array<array-key, mixed> $footer The authored footer, or a language's merge of it.
	 *
	 * @return array<string, mixed> `{description, colophon, socials, legalLinks, badges, cta, contact}`.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-may-speak-each-language-of-the-site
	 */
	private function footerParts(array $footer): array {
		$cta = $this->links(entries: [($footer['cta'] ?? null)], extra: null);

		return [
			'description' => $this->text(value: ($footer['description'] ?? '')),
			'colophon'    => $this->text(value: ($footer['colophon'] ?? '')),
			'socials'     => $this->links(entries: ($footer['socials'] ?? []), extra: 'icon'),
			'legalLinks'  => $this->links(entries: ($footer['legalLinks'] ?? []), extra: null),
			'badges'      => $this->links(entries: ($footer['badges'] ?? []), extra: null),
			'cta'         => ($cta[0] ?? null),
			'contact'     => $this->contact(contact: ($footer['contact'] ?? null)),
		];
	}//end footerParts()

	/**
	 * The footer's contact column: a title and plain lines, a line with a
	 * followable `href` rendered as a link. Null when it has no line.
	 *
	 * @param mixed $contact The authored column.
	 *
	 * @return array{title: string, lines: list<array<string, string>>}|null The column.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	private function contact(mixed $contact): ?array {
		if (is_array($contact) === false) {
			return null;
		}

		$lines = $this->contactLines(contact: $contact);
		if ($lines === []) {
			return null;
		}

		return ['title' => $this->text(value: ($contact['title'] ?? '')), 'lines' => $lines];
	}//end contact()

	/**
	 * The contact column's lines that carry text.
	 *
	 * @param array<string, mixed> $contact The authored column.
	 *
	 * @return list<array<string, string>>
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	private function contactLines(array $contact): array {
		$lines = [];
		foreach ((array)($contact['lines'] ?? []) as $line) {
			$kept = $this->contactLine(line: $line);
			if ($kept !== null) {
				$lines[] = $kept;
			}
		}

		return $lines;
	}//end contactLines()

	/**
	 * One contact line: its text, and its `href` when followable. Null without text.
	 *
	 * @param mixed $line The authored line.
	 *
	 * @return array<string, string>|null
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	private function contactLine(mixed $line): array|null {
		if (is_array($line) === false) {
			return null;
		}

		$text = $this->text(value: ($line['text'] ?? ''));
		if ($text === '') {
			return null;
		}

		$kept = ['text' => $text];
		$href = $this->text(value: ($line['href'] ?? ''));
		if ($this->followable(href: $href) === true) {
			$kept['href'] = $href;
		}

		return $kept;
	}//end contactLine()

	/**
	 * The portal's own region contents, the middle step of resolution.
	 *
	 * Known regions only, in render order. A present key is kept even when
	 * its list is empty: that is how a portal leaves a region out on every
	 * page (REQ-PTB-009). Each widget is served on named keys, and authored
	 * `style` and `class` never leave the record (REQ-PTB-007).
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, list<array<string, mixed>>> Region name to widgets.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-regions-must-resolve-page-first-then-portal-then-default-req-ptb-009
	 */
	public function regions(array $portal): array {
		$stored = $portal['regions'] ?? [];
		if (is_array($stored) === false) {
			$stored = [];
		}

		$known = $this->regions->ordered(regions: $stored);

		$served = [];
		foreach ($known as $region => $widgets) {
			$served[$region] = [];
			foreach ($widgets as $index => $widget) {
				$props = ($widget['props'] ?? []);
				if (is_array($props) === false) {
					$props = [];
				}

				unset($props['style'], $props['class']);
				$served[$region][] = [
					'id'         => $this->text(value: ($widget['id'] ?? $region.'-'.$index)),
					'widgetKey'  => $this->text(value: ($widget['widgetKey'] ?? '')),
					'slot'       => $region,
					'gridX'      => (int)($widget['gridX'] ?? 0),
					'gridY'      => (int)($widget['gridY'] ?? $index),
					'gridWidth'  => (int)($widget['gridWidth'] ?? 12),
					'gridHeight' => (int)($widget['gridHeight'] ?? 1),
					'props'      => $props,
				];
			}
		}

		return $served;
	}//end regions()

	/**
	 * The portal's regions for the JSON response: an empty map stays `{}`.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed>|stdClass Region name to widgets.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-regions-must-resolve-page-first-then-portal-then-default-req-ptb-009
	 */
	public function publicRegions(array $portal): array|stdClass {
		return $this->regions->forJson(regions: $this->regions(portal: $portal));
	}//end publicRegions()

	/**
	 * The entries that carry both a label and a followable destination.
	 *
	 * @param mixed       $entries The authored list.
	 * @param string|null $extra   One more text key an entry may carry.
	 *
	 * @return list<array<string, string>> `{label, href}` entries, plus `$extra` when set.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function links(mixed $entries, ?string $extra): array {
		$kept = [];
		if (is_array($entries) === false) {
			return [];
		}

		foreach ($entries as $entry) {
			$link = $this->linkOf(entry: $entry, extra: $extra);
			if ($link !== null) {
				$kept[] = $link;
			}
		}

		return $kept;
	}//end links()

	/**
	 * One entry's `{label, href}`, plus `$extra` when set; null without a
	 * label or a followable destination.
	 *
	 * @param mixed       $entry The authored entry.
	 * @param string|null $extra One more text key an entry may carry.
	 *
	 * @return array<string, string>|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function linkOf(mixed $entry, string|null $extra): array|null {
		if (is_array($entry) === false) {
			return null;
		}

		$label = $this->text(value: ($entry['label'] ?? ''));
		$href  = $this->text(value: ($entry['href'] ?? ''));
		if ($label === '' || $this->followable(href: $href) === false) {
			return null;
		}

		return $this->withExtra(link: ['label' => $label, 'href' => $href], entry: $entry, extra: $extra);
	}//end linkOf()

	/**
	 * The link with the entry's `$extra` text when set.
	 *
	 * @param array<string, string> $link  The link.
	 * @param array<string, mixed>  $entry The authored entry.
	 * @param string|null           $extra One more text key an entry may carry.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function withExtra(array $link, array $entry, string|null $extra): array {
		if ($extra !== null && $this->text(value: ($entry[$extra] ?? '')) !== '') {
			$link[$extra] = $this->text(value: $entry[$extra]);
		}

		return $link;
	}//end withExtra()

	/**
	 * Whether a visitor can follow this destination: an in-site route or a
	 * web, mail or phone address. A `javascript:` or `data:` target is not.
	 *
	 * @param string $href The destination.
	 *
	 * @return bool True when it may be rendered as a link.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function followable(string $href): bool {
		return preg_match('#^(/(?!/)|https?://|mailto:|tel:)#i', $href) === 1;
	}//end followable()

	/**
	 * The placeholder names a portal sets in bold in the greeting line: names
	 * as the line's braces take them, each once, at most ten.
	 *
	 * @param mixed $names The portal's `greetingLineStrong`.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-set-values-in-the-greeting-line-in-bold
	 */
	private function placeholderNames(mixed $names): array {
		if (is_array($names) === false) {
			return [];
		}

		$out = [];
		foreach ($names as $name) {
			if (is_string($name) === true && preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name) === 1 && in_array($name, $out, true) === false) {
				$out[] = $name;
			}
		}

		return array_slice($out, 0, 10);
	}//end placeholderNames()

	/**
	 * The greeting line per language: keys are language tags (`en`, `en-GB`),
	 * values the line with its braces, at most 300 characters; anything else
	 * is left out.
	 *
	 * @param mixed $lines The portal's `greetingLines`.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-greeting-line-and-the-menu-card-follow-the-page-language-req-gl-003
	 */
	private function greetingLines(mixed $lines): array {
		if (is_array($lines) === false) {
			return [];
		}

		$out = [];
		foreach ($lines as $locale => $line) {
			$text = mb_substr($this->text(value: $line), 0, 300);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end greetingLines()

	/**
	 * A config tree as plain data: objects and lists of at most 40 entries,
	 * texts trimmed to 600 characters, numbers and booleans as they are,
	 * nothing deeper than six levels; anything else is left out. Null when
	 * the value is not an object.
	 *
	 * @param mixed $value The value.
	 * @param int   $depth How deep this value sits.
	 *
	 * @return mixed
	 *
	 * @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md
	 */
	public static function plainTree(mixed $value, int $depth): mixed {
		if (is_string($value) === true) {
			return mb_substr(trim($value), 0, 600);
		}

		if (is_int($value) === true || is_bool($value) === true) {
			return $value;
		}

		if (is_array($value) === false || $depth > 6) {
			return null;
		}

		$out = [];
		foreach (array_slice($value, 0, 40, true) as $key => $item) {
			$kept = self::plainTree(value: $item, depth: $depth + 1);
			if ($kept !== null) {
				$out[$key] = $kept;
			}
		}

		if ($depth === 0 && array_is_list($value) === true) {
			return null;
		}

		return $out;
	}//end plainTree()

	/**
	 * The inbox drawn as a list beside the open message, or null for the
	 * list of cards: its texts trimmed and capped, per language.
	 *
	 * @param mixed $split The portal's `inboxSplit`.
	 *
	 * @return array<string, mixed>|null `intro`, `listNote`, `detailNote`, `senderMark`, `detailNoteIconPath` and their language maps.
	 *
	 * @spec openspec/changes/archive/2026-12-06-inbox-split/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-show-its-messages-as-a-list-beside-the-open-message
	 */
	private function inboxSplit(mixed $split): ?array {
		if (is_array($split) === false) {
			return null;
		}

		$out = [];
		foreach (['intro', 'listNote', 'detailNote'] as $key) {
			$out[$key]       = mb_substr($this->text(value: ($split[$key] ?? '')), 0, 300);
			$out[$key.'s']   = $this->greetingLines(lines: ($split[$key.'s'] ?? null));
		}

		$out['senderMark'] = mb_substr($this->text(value: ($split['senderMark'] ?? '')), 0, 8);

		// A mark before the note: an SVG path only, anything else draws none.
		// inbox-message-details: marks on the file, the download buttons and
		// the notice settings, each an SVG path only.
		foreach (['detailNoteIconPath', 'fileIconPath', 'downloadIconPath', 'settingsIconPath'] as $key) {
			$out[$key] = $this->svgPath(value: ($split[$key] ?? ''));
		}

		// Inbox-mark-unread: opt-in, off unless the portal says true.
		$out['readOnOpen'] = (($split['readOnOpen'] ?? false) === true);
		$out['markUnread'] = (($split['markUnread'] ?? false) === true);
		// Inbox-open-file: an Open button beside Download, opt-in.
		$out['openFiles'] = (($split['openFiles'] ?? false) === true);
		// Inbox-message-details: the letter's download again at the end, and
		// the attachment's buttons at the set's compact height; opt-in.
		$out['downloadAtEnd']      = (($split['downloadAtEnd'] ?? false) === true);
		$out['compactFileButtons'] = (($split['compactFileButtons'] ?? false) === true);

		// The list head, tabs and open message layout (inbox-split-record-filters).
		return $out + (new PortalInboxSplitLayout())->project(split: $split);
	}//end inboxSplit()

	/**
	 * An SVG path on a 24 px grid, or '' for anything else.
	 *
	 * @param mixed $value The configured path.
	 *
	 * @return string The path, capped at 2000 characters, or ''.
	 *
	 * @spec openspec/changes/archive/2026-12-06-inbox-message-details/specs/portal-notifications-and-preferences/spec.md#requirement-a-split-inbox-may-mark-its-file-download-and-settings-with-an-icon
	 */
	private function svgPath(mixed $value): string {
		$icon = substr($this->text(value: $value), 0, 2000);
		if (preg_match('/^[MmLlHhVvCcSsQqTtAaZz0-9 ,.eE-]+$/', $icon) === 1) {
			return $icon;
		}

		return '';
	}//end svgPath()

	/**
	 * The notice kinds My details sums up, in the portal's order: only kinds
	 * the resident can choose for, each once.
	 *
	 * @param mixed $notices The portal's `detailsNotices`.
	 *
	 * @return array<int, string> The kinds; empty shows no summary.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
	 */
	private function detailsNotices(mixed $notices): array {
		if (is_array($notices) === false || array_is_list($notices) === false) {
			return [];
		}

		$out = [];
		foreach ($notices as $kind) {
			if (in_array($kind, self::NOTICE_KINDS, true) === true && in_array($kind, $out, true) === false) {
				$out[] = $kind;
			}
		}

		return $out;
	}//end detailsNotices()

	/**
	 * A scalar as trimmed text; anything else as empty.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end text()

	/**
	 * The signed-in header's tools: whether the person chip opens a menu, and the routes of the
	 * bell and help buttons. Only routes (starting with "/") pass; anything else is left out.
	 *
	 * @param mixed $tools The portal's `headerTools`.
	 *
	 * @return array<string, bool|string>|null The tools, or null when the portal declares none.
	 */
	private function headerTools(mixed $tools): ?array {
		if (is_array($tools) === false) {
			return null;
		}

		$out = ['accountMenu' => (($tools['accountMenu'] ?? false) === true)];
		foreach (['notifications', 'help'] as $kind) {
			$route = ($tools[$kind] ?? null);
			if (is_string($route) === true && str_starts_with($route, '/') === true) {
				$out[$kind] = $route;
			}
		}

		return $out;
	}//end headerTools()

	/**
	 * The portal's page heads: per page key an eyebrow and a lede, with their translations, as
	 * trimmed text. Anything else is left out.
	 *
	 * @param mixed $heads The portal's `pageHeads`.
	 *
	 * @return array<string, array<string, mixed>> The heads, keyed by page.
	 */
	private function pageHeads(mixed $heads): array {
		if (is_array($heads) === false) {
			return [];
		}

		$words = function (mixed $head): array {
			$out = [];
			foreach (['eyebrow', 'lede'] as $key) {
				$value = ($head[$key] ?? null);
				if (is_string($value) === true && trim($value) !== '') {
					$out[$key] = trim($value);
				}
			}

			return $out;
		};

		$out = [];
		foreach ($heads as $key => $head) {
			if (is_string($key) === false || is_array($head) === false) {
				continue;
			}

			$entry        = $words($head);
			$translations = ($head['translations'] ?? []);
			if (is_array($translations) === false) {
				$translations = [];
			}

			foreach ($translations as $lang => $own) {
				if (is_string($lang) === true && is_array($own) === true && $words($own) !== []) {
					$entry['translations'][$lang] = $words($own);
				}
			}

			if ($entry !== []) {
				$out[$key] = $entry;
			}
		}

		return $out;
	}//end pageHeads()

}//end class
