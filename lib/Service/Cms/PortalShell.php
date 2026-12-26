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
	 * @param PortalFooter          $footerContent   The footer's content.
	 * @param PortalTexts           $texts           The portal's own wording of the site's strings.
	 * @param PortalOverviewShell   $overviewShell   The overview, greeting, details and block fields.
	 * @param PortalSupport         $supportContent  The support hours and the outage line.
	 */
	public function __construct(
		private readonly PortalRegionResolver $regions=new PortalRegionResolver(),
		private readonly PortalSignInText $signInText=new PortalSignInText(),
		private readonly PortalResidentMenu $residentMenu=new PortalResidentMenu(),
		private readonly PortalHelp $help=new PortalHelp(),
		private readonly PortalFooter $footerContent=new PortalFooter(),
		private readonly PortalTexts $texts=new PortalTexts(),
		private readonly PortalOverviewShell $overviewShell=new PortalOverviewShell(),
		private readonly PortalSupport $supportContent=new PortalSupport(),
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
		$overview = $this->overviewShell->project(portal: $portal);

		return [
			'authentication' => $this->authentication(portal: $portal),
			// The header's shape, and its shape while signed in (board commonground/PtTickets).
			...$this->headerVariants(portal: $portal),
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
			'detailsCards' => $overview['detailsCards'],
			// My details drawn from the account's linked record (board kvk/PtCompany); null keeps the page as it is.
			'detailsRecord'  => self::plainTree(value: ($portal['detailsRecord'] ?? null), depth: 0),
			// The notice kinds My details sums up in one line (board zuidwaard/PtAccount: Berichten en meldingen).
			'detailsNotices' => $this->detailsNotices(notices: ($portal['detailsNotices'] ?? null)),
			// The buttons beside that greeting (greeting-actions-from-the-portal).
			'greetingActions' => $overview['greetingActions'],
			// How the greeting and its date are written (greeting-punctuation-and-date-case, board kvk/PtHome).
			'greetingComma'  => (($portal['greetingComma'] ?? true) !== false),
			'greetingDateCapitalised' => (($portal['greetingDateCapitalised'] ?? true) !== false),
			// Greet by the session's salutation and name the previous sign-in over it
			// (board rijkshuisstijl/PtOverview: 'Laatst ingelogd op ...', 'Welkom, mevrouw Van Dam').
			'greetingSalutation' => (($portal['greetingSalutation'] ?? false) === true),
			'greetingDateLine' => self::greetingDateLine(portal: $portal),
			// The line's values in bold (greeting-intro-and-organisation-chooser, board kvk/PtHome)
			// and its facts from the client's rows (greeting-line-row-facts, board commonground/PtStart).
			...$this->greetingLineParts(portal: $portal),
			'greetingOrganisation' => $overview['greetingOrganisation'],
			// The counted sentence after that line, counted by the site over the overview's cases.
			'greetingCounts' => $overview['greetingCounts'],
			// The company's facts on the overview, filled from the session (example-site-mijn-kvk T03).
			'organisationCard' => $overview['organisationCard'],
			// The facts the company checks, each with its change link, and the side column's own blocks
			// (overview-facts-check-and-aside, board kvk/PtHome).
			'factsCheck' => $overview['factsCheck'],
			'overviewAside' => $overview['overviewAside'],
			// The portal's own notes under a block an app contributes (an offer, a contract).
			'blockNotes' => $overview['blockNotes'],
			'blockLayout' => $overview['blockLayout'],
			// The portal's own overview on /mijn: greeting band, figures and app blocks (portal-declared-overview).
			'overview' => $overview['overview'],
			// The portal's own head over an open record: status badge, meta line, intro.
			'recordHeads' => $overview['recordHeads'],
			'breadcrumb'     => $this->breadcrumb(portal: $portal),
			// The own area without a trail, and a portal whose `/` opens the own area.
			...self::ownAreaFlags(portal: $portal),
			// The portal's eyebrow and lede around an own-area page's title (boards conduction/PtDocuments, PtMessages).
			'pageHeads' => $overview['pageHeads'],
			// The bell, help button and account menu of a signed-in header (boards conduction/PtHeader).
			'headerTools'    => $this->headerTools(tools: ($portal['headerTools'] ?? null)),
			'residentMenu'   => $this->residentMenu->project(portal: $portal),
			// How Mijn zaken draws its list (zuiddrecht-resident-pages-match-the-boards).
			'myCases'        => $this->myCases(portal: $portal),
			...$this->footerBlocks(portal: $portal),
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
	 * The footer and, beside it, when support answers and whom to call in an
	 * outage, shown on every signed-in page (REQ-CSP-005).
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `footer` and `support`.
	 *
	 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
	 */
	private function footerBlocks(array $portal): array {
		return [
			'footer'  => $this->footerContent->project(portal: $portal),
			'support' => $this->supportContent->project(support: ($portal['support'] ?? null)),
		];
	}//end footerBlocks()

	/**
	 * Which line the greeting's date shows: the previous sign-in, or today.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return string `lastLogin` or `today`.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
	 */
	private static function greetingDateLine(array $portal): string {
		return match ($portal['greetingDateLine'] ?? '') {
			'lastLogin' => 'lastLogin',
			default     => 'today',
		};
	}//end greetingDateLine()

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
	 * The header's shape and its shape while signed in ('' when it keeps one shape).
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array{headerVariant: string, signedInHeaderVariant: string} Both shapes.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-may-give-its-header-another-shape-while-signed-in
	 */
	private function headerVariants(array $portal): array {
		return [
			'headerVariant'         => $this->headerVariant(portal: $portal),
			'signedInHeaderVariant' => $this->signedInHeaderVariant(portal: $portal),
		];
	}//end headerVariants()

	/**
	 * The header variant while someone is signed in, or '' when the portal keeps one shape.
	 *
	 * Board commonground/PtHeader draws a visitor's header on one row, while the signed-in
	 * boards (commonground/PtTickets) put the own-area menu in a bar under the name.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return string `double`, `single`, `emblem` or ''.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-may-give-its-header-another-shape-while-signed-in
	 */
	private function signedInHeaderVariant(array $portal): string {
		$chosen = $portal['signedInHeaderVariant'] ?? null;
		if (is_string($chosen) === true && in_array($chosen, self::HEADER_VARIANTS, true) === true) {
			return $chosen;
		}

		return '';
	}//end signedInHeaderVariant()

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
	 * The parts of the greeting line beyond its words: the placeholders set
	 * in bold and the facts read from the client's rows.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return array{greetingLineStrong: array<int, string>, greetingLineFacts: array<string, array<string, mixed>>}
	 *
	 * @spec openspec/changes/greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
	 */
	private function greetingLineParts(array $portal): array {
		return [
			'greetingLineStrong' => $this->placeholderNames(names: ($portal['greetingLineStrong'] ?? null)),
			'greetingLineFacts'  => (new PortalGreetingLineFacts())->project(facts: ($portal['greetingLineFacts'] ?? null)),
		];
	}//end greetingLineParts()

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
		foreach (['notifications', 'help', 'organisation'] as $kind) {
			$route = ($tools[$kind] ?? null);
			if (is_string($route) === true && str_starts_with($route, '/') === true) {
				$out[$kind] = $route;
			}
		}

		return array_merge($out, self::headerMenuTools(tools: $tools));
	}//end headerTools()

	/**
	 * What the account menu and the signed-out header add: the menu's own entries, the other
	 * languages in the menu (only with the menu itself) and the signed-out word. The site checks
	 * each entry and word; here only their shape passes.
	 *
	 * @param array<string, mixed> $tools The portal's `headerTools`.
	 *
	 * @return array<string, mixed> The declared tools, none when nothing is declared.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-list-its-languages-in-the-account-menu
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-add-its-own-entries-to-the-account-menu
	 */
	private static function headerMenuTools(array $tools): array {
		$out = [];
		if (is_array($tools['menuItems'] ?? null) === true) {
			$out['menuItems'] = array_values(array_filter($tools['menuItems'], 'is_array'));
		}

		if (is_scalar($tools['signIn'] ?? null) === true || is_array($tools['signIn'] ?? null) === true) {
			$out['signIn'] = $tools['signIn'];
		}

		return array_merge($out, self::headerFlags(tools: $tools));
	}//end headerMenuTools()

	/**
	 * The header's on/off switches, each passed only as true. The account-menu ones only hold with
	 * the menu itself: the other languages in the menu (board conduction/PtHeader) and the own area
	 * first and the organisation switch (board conduction/PtChrome). The globe language button
	 * beside the bell holds on its own (board conduction/PtChrome).
	 *
	 * @param array<string, mixed> $tools The portal's `headerTools`.
	 *
	 * @return array<string, bool> Each switch that is on, as `name => true`.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-list-its-languages-in-the-account-menu
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-put-the-own-area-first-in-the-account-menu
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-offer-its-languages-as-one-button-beside-the-bell
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
	 */
	private static function headerFlags(array $tools): array {
		$menu    = (($tools['accountMenu'] ?? false) === true);
		$allowed = [
			'languagesInMenu'    => $menu,
			'accountEntryFirst'  => $menu,
			'languageMenu'       => true,
			'organisationSwitch' => $menu,
		];
		$on      = array_filter(
			array: $allowed,
			callback: static fn (bool $ok, string $flag): bool => $ok === true && ($tools[$flag] ?? false) === true,
			mode: ARRAY_FILTER_USE_BOTH
		);

		return array_fill_keys(keys: array_keys(array: $on), value: true);
	}//end headerFlags()

	/**
	 * The own area's two switches: no breadcrumb trail in it (boards kvk/PtHome and the other
	 * Mijn KVK pages), and a portal without a public start whose `/` opens it (boards
	 * conduction/PtSignIn, PtHome).
	 *
	 * @param array<string, mixed> $portal The portal object.
	 *
	 * A closed portal starts in its own area too: it has no public start at all.
	 *
	 * @return array{ownAreaBreadcrumb: bool, startsInOwnArea: bool, closed: bool}
	 *
	 * @spec openspec/specs/site-navigation/spec.md#requirement-a-portal-may-show-its-own-area-without-a-breadcrumb
	 * @spec openspec/specs/site-navigation/spec.md#requirement-a-portal-may-start-in-its-own-area
	 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	private static function ownAreaFlags(array $portal): array {
		return [
			'ownAreaBreadcrumb' => (($portal['ownAreaBreadcrumb'] ?? true) !== false),
			'startsInOwnArea'   => (($portal['startsInOwnArea'] ?? false) === true || ($portal['closed'] ?? false) === true),
			'closed'            => (($portal['closed'] ?? false) === true),
		];
	}//end ownAreaFlags()

}//end class
