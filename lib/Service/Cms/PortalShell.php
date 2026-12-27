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
	 * The overview shell's parts the shell passes on unchanged, in the order the site reads them:
	 * the greeting's buttons, organisation and counted sentence (greeting-actions-from-the-portal);
	 * the company's facts card (example-site-mijn-kvk T03); the facts the company checks and the side
	 * column's blocks (overview-facts-check-and-aside, board kvk/PtHome); the portal's notes under an
	 * app's block and their layout; the portal's own overview on /mijn (portal-declared-overview); and
	 * the head over an open record (status badge, meta line, intro).
	 *
	 * @var list<string>
	 */
	private const OVERVIEW_KEYS = [
		'greetingActions',
		'greetingOrganisation',
		'greetingCounts',
		'organisationCard',
		'factsCheck',
		'overviewAside',
		'blockNotes',
		'blockLayout',
		'overview',
		'recordHeads',
	];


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
	 * @param PortalGreetingShell   $greeting        The greeting, account label and details intro fields.
	 * @param PortalInboxShell      $inbox           The inbox fields and the notice kinds My details sums up.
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
		private readonly PortalGreetingShell $greeting=new PortalGreetingShell(),
		private readonly PortalInboxShell $inbox=new PortalInboxShell(),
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
			...$this->headerPart(portal: $portal),
			...$this->overviewPart(overview: $overview, portal: $portal),
			...$this->ownAreaPart(overview: $overview, portal: $portal),
		];
	}//end project()

	/**
	 * The header, its search and the greeting.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed>
	 */
	private function headerPart(array $portal): array {
		return [
			'authentication' => $this->authentication(portal: $portal),
			// The header's shape, and its shape while signed in (board commonground/PtTickets).
			...$this->headerVariants(portal: $portal),
			// Names or short codes in the header's language switch (site-french-and-german T05).
			'languageSwitch' => $this->languageSwitch(portal: $portal),
			...$this->inbox->project(portal: $portal),
			'headerSearch'   => $this->headerSearch(portal: $portal),
			...$this->greeting->project(portal: $portal),
		];
	}//end headerPart()

	/**
	 * What the overview shell contributes, and the details record.
	 *
	 * @param array<string, mixed> $overview The overview shell's projection.
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed>
	 */
	private function overviewPart(array $overview, array $portal): array {
		$passed = array_map(static fn (string $key): mixed => $overview[$key], self::OVERVIEW_KEYS);
		return array_merge(
			[
				// The portal's own cards at the end of My details, such as privacy (board zuidwaard/PtAccount).
				'detailsCards'  => $overview['detailsCards'],
				// My details drawn from the account's linked record (board kvk/PtCompany); null keeps the page as it is.
				'detailsRecord' => self::plainTree(value: ($portal['detailsRecord'] ?? null), depth: 0),
			],
			array_combine(self::OVERVIEW_KEYS, $passed)
		);
	}//end overviewPart()

	/**
	 * The own area's trail, tools, menu, footer, regions and words.
	 *
	 * @param array<string, mixed> $overview The overview shell's projection.
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed>
	 */
	private function ownAreaPart(array $overview, array $portal): array {
		return [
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
	}//end ownAreaPart()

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
				$served[$region][] = $this->servedWidget(widget: (array)$widget, place: ['region' => (string)$region, 'index' => (int)$index]);
			}
		}

		return $served;
	}//end regions()

	/**
	 * One region widget as served: its grid cell and its props without style and class.
	 *
	 * @param array<string, mixed>              $widget The stored widget.
	 * @param array{region: string, index: int} $place  The region it sits in and its place there.
	 *
	 * @return array<string, mixed>
	 */
	private function servedWidget(array $widget, array $place): array {
		return [
			'id'         => $this->text(value: ($widget['id'] ?? $place['region'].'-'.$place['index'])),
			'widgetKey'  => $this->text(value: ($widget['widgetKey'] ?? '')),
			'slot'       => $place['region'],
			'gridX'      => (int)($widget['gridX'] ?? 0),
			'gridY'      => (int)($widget['gridY'] ?? $place['index']),
			'gridWidth'  => (int)($widget['gridWidth'] ?? 12),
			'gridHeight' => (int)($widget['gridHeight'] ?? 1),
			'props'      => $this->servedProps(widget: $widget),
		];
	}//end servedWidget()

	/**
	 * A stored widget's props without style and class.
	 *
	 * @param array<string, mixed> $widget The stored widget.
	 *
	 * @return array<string, mixed>
	 */
	private function servedProps(array $widget): array {
		$props = ($widget['props'] ?? []);
		if (is_array($props) === false) {
			return [];
		}

		unset($props['style'], $props['class']);
		return $props;
	}//end servedProps()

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

		if ($depth === 0 && array_is_list($value) === true) {
			return null;
		}

		return self::plainBranch(value: $value, depth: $depth);
	}//end plainTree()

	/**
	 * The plain entries of an array, one level deeper, capped at 40.
	 *
	 * @param array<mixed> $value The array.
	 * @param int          $depth How deep the array sits.
	 *
	 * @return array<mixed>
	 */
	private static function plainBranch(array $value, int $depth): array {
		$out = [];
		foreach (array_slice($value, 0, 40, true) as $key => $item) {
			$kept = self::plainTree(value: $item, depth: $depth + 1);
			if ($kept !== null) {
				$out[$key] = $kept;
			}
		}

		return $out;
	}//end plainBranch()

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

		return array_merge($out, self::headerMenuTools(tools: $tools), self::accountEntryRoute(tools: $tools));
	}//end headerTools()

	/**
	 * The route the account menu's first entry opens, only with the menu itself and only as a route.
	 *
	 * @param array<string, mixed> $tools The portal's `headerTools`.
	 *
	 * @return array<string, string> The route as `accountEntryRoute`, or nothing.
	 *
	 * @spec openspec/changes/account-menu-opens-account/specs/site-chrome/spec.md#requirement-a-portal-may-name-the-route-of-the-account-menus-first-entry
	 */
	private static function accountEntryRoute(array $tools): array {
		$route = ($tools['accountEntryRoute'] ?? null);
		$valid = (($tools['accountMenu'] ?? false) === true && is_string($route) === true && str_starts_with($route, '/') === true);

		if ($valid === true) {
			return ['accountEntryRoute' => $route];
		}

		return [];
	}//end accountEntryRoute()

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
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	private static function ownAreaFlags(array $portal): array {
		return [
			'ownAreaBreadcrumb' => (($portal['ownAreaBreadcrumb'] ?? true) !== false),
			'startsInOwnArea'   => (($portal['startsInOwnArea'] ?? false) === true || ($portal['closed'] ?? false) === true),
			'closed'            => (($portal['closed'] ?? false) === true),
		];
	}//end ownAreaFlags()

}//end class
