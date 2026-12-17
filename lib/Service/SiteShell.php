<?php

/**
 * Portaliq Site Shell (portal-white-label-runtime-config)
 *
 * What the site shell template renders: the portal the request names, its theme, head and notices.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\SiteShellInterface;
use OCA\Portaliq\Service\Cms\SiteCreator;
use OCA\Portaliq\Service\Cms\SiteIcon;
use OCA\Portaliq\Service\Theme\PortalHouseStyle;
use OCA\Portaliq\Kernel\Contracts\SiteOrganisationInterface;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalNoticeReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRuntimeConfigResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalThemeResolverInterface;
use OCA\Portaliq\Kernel\Contracts\SiteHeadInterface;

/**
 * The values the site shell template is rendered with.
 *
 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.2
 */
class SiteShell implements SiteShellInterface {
	/**
	 * The portal slug this request names, once read (see requestedPortalSlug()).
	 *
	 * @var string|null
	 */
	private ?string $requestedSlug = null;

	/**
	 * The theme of the portal the request names.
	 *
	 * @var SiteShellTheme|null
	 */
	private ?SiteShellTheme $themeOfRequest = null;

	/**
	 * How the pages of the site are addressed on this request's host.
	 *
	 * @var SiteAddressing
	 */
	private readonly SiteAddressing $addressing;

	/**
	 * Constructor.
	 *
	 * @param IRequest                    $request        The request.
	 * @param PortalResolverInterface              $portalResolver Resolves the serving portal.
	 * @param PortalThemeResolverInterface         $themeResolver  Maps the portal's theme to a token stylesheet.
	 * @param IURLGenerator               $urlGenerator   Builds the content API base and the logo address.
	 * @param SiteHeadInterface                    $siteHead       The head of the page a site request asks for.
	 * @param PortalNoticeReaderInterface          $notices        The notices running on the signed-in surface now.
	 * @param PortalRuntimeConfigResolverInterface $configResolver Resolves the runtime config built from the portal.
	 * @param SiteIcon|null               $siteIcon       The portal's own tab icon; null leaves it to the theme.
	 * @param SiteOrganisationInterface|null $siteOrganisation Names the portal's organisation in the head's creator.
	 * @param PortalHouseStyle|null          $houseStyle       Puts the instance's house style on a portal that follows it.
	 */
	public function __construct(
		private readonly IRequest $request,
		private readonly PortalResolverInterface $portalResolver,
		private readonly PortalThemeResolverInterface $themeResolver,
		private readonly IURLGenerator $urlGenerator,
		private readonly SiteHeadInterface $siteHead,
		private readonly PortalNoticeReaderInterface $notices,
		private readonly PortalRuntimeConfigResolverInterface $configResolver,
		private readonly ?SiteIcon $siteIcon=null,
		private readonly ?SiteOrganisationInterface $siteOrganisation=null,
		private readonly ?PortalHouseStyle $houseStyle=null,
	) {
		$this->addressing = new SiteAddressing(portalResolver: $portalResolver, urlGenerator: $urlGenerator);
	}//end __construct()

	/**
	 * The template parameters of the site shell.
	 *
	 * @param string $path The path under the site route (`/site/afval`), or ''.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-verified-domain-may-serve-the-site-at-its-root-req-srh-001
	 */
	public function templateParams(string $path = ''): array {
		$theme = $this->theme();

		return [
			// The ONLY things resolved server-side: which site, when the caller
			// named one (`?portal=` or `?org=`), and which token stylesheet to
			// load. Host resolution, the normal path, needs nothing here.
			'portalConfig' => [
				'portal'  => $this->requestedPortalSlug(),
				'apiBase' => $this->urlGenerator->linkToRoute('portaliq.content.site'),
				// The serving portal's slug, resolved the same way the theme
				// above is (host, or the named site). Content still comes from
				// the API; this only lets first-party campaign capture key its
				// storage by portal at boot, synchronously, instead of after
				// the site fetch, where a quick visitor lost the landing.
				'resolvedPortal' => $this->siteResolvedSlug(),
				// Title: see siteTitle(). Signed-in notices: see sitePortalNotices().
				'title' => $this->siteTitle(),
				'signin' => $this->siteSignin(),
				'portalNotices' => $this->sitePortalNotices(),
				// How page addresses read on this host: at its root, or under
				// the site route, and the page its bare address opens
				// (site-at-the-root-of-a-portal-host). Read from the verified
				// domain the host matches, so an unknown host gets neither.
				'addressing' => $this->addressing->forRequest(
					request: $this->request,
					portalSlug: $this->requestedPortalSlug()
				),
			],
			// THEME TOKENS ARE THE ONE THING THAT CANNOT WAIT FOR THE API.
			// Everything else this renderer shows is fetched after boot,
			// and that is the point of the headless split. Colours are
			// different in kind: resolving them client-side means the
			// first paint is unthemed and the page visibly repaints into
			// its brand a moment later. A consumer that is NOT this
			// renderer gets the same information — `theme` is on
			// `/api/content/site` — so this resolves no content the
			// contract withholds; it only decides which stylesheet tag to emit.
			'themeStylesheet' => $theme->stylesheet(),
			// The sets it extends, parent first, and the portal's own token
			// overrides (portal-theme-blocks-and-contributed-pages REQ-PTB-002, REQ-PTB-003).
			'themeParents' => $theme->parents(),
			'themeTokenCss' => $theme->tokenCss(),
			'themeLogoUrl' => $theme->logoUrl(),
			'themeAppSheets' => $theme->appSheets(),
			// How the set draws its hero band (hero-links-read-on-every-hero).
			'themeHeroGround' => $theme->heroGround(),
			// The NLDS token set this app ships for the serving portal's
			// theme, when it has one. Separate from the line above because
			// they answer different questions: that one is "which theme
			// app file", this one is "do we have the `--utrecht-*` tokens
			// the component CSS reads".
			'nldsStylesheet'  => $theme->nldsStylesheet(),
			// The standalone shell owns the whole document now, so it needs
			// the document language. Resolved from Accept-Language the same
			// way index() does — the visitor is unauthenticated here, so
			// there is no session locale to prefer.
			//
			// Never the empty string: this value becomes `<html lang="">`,
			// which is a WCAG failure and is exactly the shape a request
			// carrying no Accept-Language would otherwise produce.
			'locale'          => $this->siteLocale(),
			'head'            => $this->siteHead(path: $path),
			// The plain version of this page, for the notice a browser
			// without JavaScript shows (site-honest-without-javascript).
			'plainUrl'        => $this->plainUrl(path: $path),
			// The portal's favicon, else its logo (portal-identity-from-the-admin
			// REQ-PIA-002). The template falls back to the theme's icon, then
			// this app's own mark.
			'portalIcon'      => $this->sitePortalIcon(),
			// The portal's own logo, which the header draws over its set's
			// (example-site-binds-its-organisation-and-logo), and its light logo
			// for the dark footer band (mijn-kvk-footer); '' leaves the set's.
			...$this->sitePortalLogos(),
			// Who made the pages, with the organisation's kind (REQ-PIA-003).
			'creator'         => $this->siteCreator(),
		];
	}//end templateParams()

	/**
	 * The address of the plain version of the page this request asks for:
	 * `/site/plain` with the route, the portal, the search and the page carried
	 * over. The route is the path under the site route, else the request's
	 * `route`; the portal is the slug the request names (never a raw `?org=`).
	 * A `/` in a value stays readable, every other reserved character is
	 * encoded.
	 *
	 * @param string $path The path under the site route, or ''.
	 *
	 * @return string The address.
	 *
	 * @spec openspec/changes/archive/2026-11-28-site-honest-without-javascript/specs/site-without-javascript/spec.md#requirement-every-site-page-says-so-when-javascript-is-off-req-shj-001
	 */
	public function plainUrl(string $path = ''): string {
		$route = trim($path, '/');
		if ($route !== '') {
			$route = '/' . $route;
		}

		if ($route === '') {
			$route = trim((string)$this->request->getParam('route', ''));
		}

		$query = [];
		$values = [
			'route'   => $route,
			'portal'  => $this->requestedPortalSlug(),
			'_search' => $this->stringParam(name: '_search'),
			'_page'   => $this->stringParam(name: '_page'),
		];
		foreach ($values as $name => $value) {
			if ($value !== '') {
				$query[] = $name . '=' . str_replace('%2F', '/', rawurlencode($value));
			}
		}

		$plain = $this->urlGenerator->linkToRoute('portaliq.portalPage.site') . '/plain';
		if ($query === []) {
			return $plain;
		}

		return $plain . '?' . implode('&', $query);
	}//end plainUrl()

	/**
	 * What the plain version of the page this request asks for is built from:
	 * the serving portal, resolved the way the head resolves it, the route
	 * (`?route=`, else the landing page of the host), the document language,
	 * the slug the request names, and the search term and page number.
	 *
	 * @return array{portal: array<string, mixed>|null, route: string, locale: string, slug: string, query: string, page: int, record: string}
	 *
	 * @spec openspec/changes/archive/2026-11-28-site-honest-without-javascript/specs/site-without-javascript/spec.md#requirement-the-server-renders-a-plain-version-of-every-public-page-req-shj-002
	 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t3
	 */
	public function plainRequest(): array {
		$slug = $this->requestedPortalSlug();
		try {
			$portal = $this->portalResolver->resolve(request: $this->request, portalSlug: $slug);
		} catch (\Throwable) {
			$portal = null;
		}

		$page = 1;
		if (ctype_digit($this->stringParam(name: '_page')) === true) {
			$page = max(1, (int)$this->stringParam(name: '_page'));
		}

		return [
			'portal' => $portal,
			'route'  => $this->addressing->route(request: $this->request, portalSlug: $slug, path: ''),
			'locale' => $this->siteLocale(),
			'slug'   => $slug,
			'query'  => $this->stringParam(name: '_search'),
			'page'   => $page,
			'record' => $this->stringParam(name: 'record'),
		];
	}//end plainRequest()

	/**
	 * A request parameter as a trimmed string; anything that is not a string or
	 * a number (an array from `?x[]=`) is ''.
	 *
	 * @param string $name The parameter.
	 *
	 * @return string The value, or ''.
	 *
	 * @spec openspec/changes/archive/2026-11-28-site-honest-without-javascript/specs/site-without-javascript/spec.md#requirement-every-site-page-says-so-when-javascript-is-off-req-shj-001
	 */
	private function stringParam(string $name): string {
		$value = $this->request->getParam($name, '');
		if (is_string($value) === false && is_int($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end stringParam()

	/**
	 * Whether this request resolves to a portal at all: by the slug it names
	 * or by its host. False for an unknown host, an unverified domain and an
	 * unknown slug, which the caller answers with 404.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-host-that-resolves-no-portal-must-get-no-site-req-srh-003
	 */
	public function servesAPortal(): bool {
		return $this->siteResolvedSlug() !== '';
	}//end servesAPortal()

	/**
	 * The theme of the portal this request names.
	 *
	 * @return SiteShellTheme
	 */
	private function theme(): SiteShellTheme {
		if ($this->themeOfRequest === null) {
			$this->themeOfRequest = new SiteShellTheme(
				request: $this->request,
				portalResolver: $this->portalResolver,
				themeResolver: $this->themeResolver,
				urlGenerator: $this->urlGenerator,
				slug: $this->requestedPortalSlug(),
				houseStyle: $this->houseStyle
			);
		}

		return $this->themeOfRequest;
	}//end theme()

	/**
	 * The portal this request names, read once: `?portal=`, else the one
	 * published portal of the organisation `?org=` names, else '' (the host
	 * decides). Mails built for an organisation carry `?org=`, and so did
	 * every `/portal` link, so the site reads it too (REQ-SRP-048).
	 *
	 * Only a resolved portal's slug comes out of `?org=`, never the raw value.
	 *
	 * @return string The slug, or ''.
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-old-portal-links-must-land-on-the-site-req-srp-048
	 */
	public function requestedPortalSlug(): string {
		if ($this->requestedSlug !== null) {
			return $this->requestedSlug;
		}

		$slug = (string)(new RequestedPortal())->slug(request: $this->request);
		$org = trim((string)$this->request->getParam('org', ''));
		if ($slug === '' && $org !== '') {
			try {
				$portal = $this->portalResolver->resolveByOrganisation(organisation: $org);
				$slug = (string)($portal['slug'] ?? '');
			} catch (\Throwable) {
				$slug = '';
			}
		}

		$this->requestedSlug = $slug;
		return $slug;
	}//end requestedPortalSlug()

	/**
	 * The document language for the standalone shell, never empty.
	 *
	 * `resolveLocale()` answers '' when the request carries no usable
	 * `Accept-Language`, which is the ordinary case for a bot, a curl, or a
	 * browser with the header stripped. Passing that through would emit
	 * `<html lang="">` — a WCAG 3.1.1 failure that no screenshot shows and no
	 * functional test notices, because the page otherwise renders perfectly.
	 *
	 * @return string A non-empty BCP-47 tag.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-request-must-resolve-to-exactly-one-portal-or-to-none
	 */
	private function siteLocale(): string {
		// A language the visitor chose with the site's switch wins over the
		// browser's, as it does for the content the site loads.
		$chosen = $this->chosenLocale();
		if ($chosen !== '') {
			return $this->portalResolver->chosenLocaleFor(portal: $this->servingPortal(), locale: $chosen);
		}

		$locale = $this->resolveLocale();
		if ($locale === '') {
			$locale = 'nl';
		}

		return $this->portalResolver->localeFor(portal: $this->servingPortal(), locale: $locale);
	}//end siteLocale()

	/**
	 * The language the visitor chose with the site's switch (`?lang=`), or ''.
	 *
	 * @return string A well-formed language tag, or ''.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
	 */
	private function chosenLocale(): string {
		$value = $this->request->getParam('lang');
		if (is_string($value) === false) {
			return '';
		}

		$value = strtolower(trim($value));
		if (preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/', $value) !== 1) {
			return '';
		}

		return $value;
	}//end chosenLocale()

	/**
	 * The portal this request is served as, for its declared locales; null
	 * when it cannot be resolved (the visitor's language is served as asked).
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
	 */
	private function servingPortal(): ?array {
		try {
			return $this->portalResolver->resolve(request: $this->request, portalSlug: $this->requestedPortalSlug());
		} catch (\Throwable) {
			return null;
		}
	}//end servingPortal()

	/**
	 * The document head for the route this request asks for
	 * (site-page-seo-history-and-media). Headless is kept: it is the same
	 * anonymous read the content API makes, so it resolves nothing a consumer
	 * of the API cannot read, and the renderer still fetches the page itself.
	 *
	 * The route is the one the request asks for: its path under the site
	 * route, its `?route=`, or the landing page of its host. The canonical
	 * address is the short one on a domain that serves the site at its root
	 * (site-at-the-root-of-a-portal-host).
	 *
	 * @param string $path The path under the site route, or ''.
	 *
	 * @return array{title: string, description: string, robots: string, canonical: string, ogImage: string}
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-verified-domain-may-serve-the-site-at-its-root-req-srh-001
	 */
	private function siteHead(string $path = ''): array {
		$portalSlug = $this->requestedPortalSlug();
		try {
			$portal = $this->portalResolver->resolve(request: $this->request, portalSlug: $portalSlug);
		} catch (\Throwable) {
			$portal = null;
		}

		$route = $this->addressing->route(request: $this->request, portalSlug: $portalSlug, path: $path);

		return $this->siteHead->for(
			portal: $portal,
			route: $route,
			locale: $this->siteLocale(),
			canonical: $this->addressing->canonical(request: $this->request, portalSlug: $portalSlug, route: $route)
		);
	}//end siteHead()

	/**
	 * The serving portal's own tab icon, or '' when it sets none that resolves.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
	 */
	private function sitePortalIcon(): string {
		if ($this->siteIcon === null) {
			return '';
		}

		try {
			$portal = $this->portalResolver->resolve(request: $this->request, portalSlug: $this->requestedPortalSlug());
			// A portal wearing the house style shows that set's icon and logo.
			$portal = ($this->houseStyle?->applyTo(portal: $portal) ?? $portal);
			return $this->siteIcon->forPortal(portal: $portal);
		} catch (\Throwable) {
			return '';
		}
	}//end sitePortalIcon()

	/**
	 * The serving portal's own logo and its light logo; each '' when it sets none that resolves.
	 *
	 * @return array{portalLogoUrl: string, portalLightLogoUrl: string}
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-header-draws-the-portals-own-logo
	 */
	private function sitePortalLogos(): array {
		$logos = ['portalLogoUrl' => '', 'portalLightLogoUrl' => ''];
		if ($this->siteIcon === null) {
			return $logos;
		}

		try {
			$portal = $this->portalResolver->resolve(request: $this->request, portalSlug: $this->requestedPortalSlug());
			// A portal wearing the house style shows that set's icon and logo.
			$portal = ($this->houseStyle?->applyTo(portal: $portal) ?? $portal);
			// Each is kept as soon as it resolves, so a failing light logo leaves the logo.
			$logos['portalLogoUrl']      = $this->siteIcon->logoForPortal(portal: $portal);
			$logos['portalLightLogoUrl'] = $this->siteIcon->lightLogoForPortal(portal: $portal);
		} catch (\Throwable) {
			// What resolved stays; the rest leaves the set's.
		}

		return $logos;
	}//end sitePortalLogos()

	/**
	 * The head's `DCTERMS.creator`: the portal's organisation and its type, or ''.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-names-its-organisation-type-from-tooi-req-pia-003
	 */
	private function siteCreator(): string {
		try {
			$portal = $this->portalResolver->resolve(request: $this->request, portalSlug: $this->requestedPortalSlug());
			if ($portal === null) {
				return '';
			}

			return (new SiteCreator())->content(portal: $portal, organisation: $this->siteOrganisation?->forPortal(portal: $portal));
		} catch (\Throwable) {
			return '';
		}
	}//end siteCreator()

	/**
	 * The sign-in settings the site needs at boot, from the same resolver
	 * `/portal` uses, so the two surfaces offer the same ways in.
	 *
	 * @return array{devLogin: bool, silentSignIn: string, signinOrganisation: string, audience: string,
	 *               waysIn: array<string, mixed>, exampleResident: string, exampleResidents: list<array<string, mixed>>}
	 *
	 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
	 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/tasks.md#T07
	 * @spec openspec/changes/archive/2026-11-29-demo-sign-in-beside-the-account/specs/example-resident/spec.md#requirement-a-demo-may-sign-in-each-example-resident-with-one-click
	 */
	private function siteSignin(): array {
		$portal = $this->configResolver->resolvePortal(
			request: $this->request,
			portalSlug: $this->requestedPortalSlug(),
			orgValue: ''
		);
		$config = $this->configResolver->runtimeConfigFor(portal: $portal, orgValue: '', locale: $this->siteLocale());

		return [
			'devLogin'             => (($config['devLogin'] ?? false) === true),
			'silentSignIn'         => (string)($config['silentSignIn'] ?? ''),
			'signinOrganisation'   => (string)($config['signinOrganisation'] ?? ''),
			'audience'             => (string)($config['audience'] ?? ''),
			// The doors besides the sign-in buttons (identity-ways-in-screens T07).
			'waysIn'               => (array)($config['waysIn'] ?? []),
			// One click on a demo per example resident (demo-sign-in-beside-the-account).
			'exampleResident'      => (string)($config['exampleResident'] ?? ''),
			'exampleResidents'     => array_values((array)($config['exampleResidents'] ?? [])),
		];
	}//end siteSignin()

	/**
	 * The notices running now on the signed-in surface of the serving portal,
	 * or none when the request resolves no portal. The site shows them next
	 * to the public ones once a resident is signed in, as `/portal` did
	 * (operate-maintenance-notice, site-reaches-portal-parity REQ-SRP-010).
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-notices-must-show-above-every-page-req-srp-010
	 */
	private function sitePortalNotices(): array {
		$slug = $this->siteResolvedSlug();
		if ($slug === '') {
			return [];
		}

		try {
			return $this->notices->active(portal: $slug, surface: 'portal');
		} catch (\Throwable) {
			return [];
		}
	}//end sitePortalNotices()

	/**
	 * The serving portal's slug, or '' when the request resolves to none.
	 *
	 * @return string The slug.
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-utm-capture-is-first-party-portal-scoped-and-honest-about-being-advisory
	 */
	private function siteResolvedSlug(): string {
		try {
			$portal = $this->portalResolver->resolve(
				request: $this->request,
				portalSlug: $this->requestedPortalSlug()
			);
		} catch (\Throwable) {
			return '';
		}

		return (string)($portal['slug'] ?? '');
	}//end siteResolvedSlug()

	/**
	 * The serving portal's display title, or '' when the request resolves to
	 * no portal.
	 *
	 * Fails to the empty string on every miss — unknown host, unknown slug, a
	 * resolver that throws — and the template then renders its own neutral
	 * fallback. Never another portal's name: a tab reading "Gemeente Tilburg"
	 * on somebody else's site is a branding leak that looks entirely correct.
	 *
	 * @return string The portal title, or ''.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-request-must-resolve-to-exactly-one-portal-or-to-none
	 */
	private function siteTitle(): string {
		try {
			$portal = $this->portalResolver->resolve(
				request: $this->request,
				portalSlug: $this->requestedPortalSlug()
			);
		} catch (\Throwable) {
			return '';
		}

		if ($portal === null) {
			return '';
		}

		return (string)($portal['title'] ?? '');
	}//end siteTitle()

	/**
	 * Resolve the visitor's locale from the `Accept-Language` header
	 * (portal-spa-i18n-locale-support) — the visitor is unauthenticated at
	 * this point, so there is no session/tenant locale to prefer yet. Only
	 * the first (highest-priority) language tag is read; normalisation to a
	 * supported locale (falling back to `nl`) happens in
	 * `PortalOrganisationConfigService`.
	 *
	 * @return string The raw first `Accept-Language` tag, or `''` when absent.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-the-public-site-must-render-its-own-words-through-a-locale-aware-translation-layer
	 */
	private function resolveLocale(): string {
		$header = $this->request->getHeader('Accept-Language');
		if ($header === '') {
			return '';
		}

		$first = explode(',', $header)[0];
		$first = explode(';', $first)[0];

		return trim($first);
	}//end resolveLocale()
}//end class
