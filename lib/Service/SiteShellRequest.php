<?php

/**
 * Portaliq Site Shell Request
 *
 * What the site shell reads off the request: the portal it names, the
 * language it asks for, how its pages are addressed, its theme and the
 * head's creator.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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

use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalThemeResolverInterface;
use OCA\Portaliq\Kernel\Contracts\SiteOrganisationInterface;
use OCA\Portaliq\Service\Cms\SiteCreator;
use OCA\Portaliq\Service\Theme\PortalHouseStyle;
use OCP\IRequest;
use OCP\IURLGenerator;

/**
 * The request-reading half of the site shell.
 *
 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.2
 */
class SiteShellRequest {
	/**
	 * The portal slug this request names, once read (see slug()).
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
	private SiteAddressing $addressing;

	/**
	 * Resolves the serving portal.
	 *
	 * @var PortalResolverInterface
	 */
	private PortalResolverInterface $portalResolver;

	/**
	 * Maps the portal's theme to a token stylesheet.
	 *
	 * @var PortalThemeResolverInterface
	 */
	private PortalThemeResolverInterface $themeResolver;

	/**
	 * Builds the content API base and the logo address.
	 *
	 * @var IURLGenerator
	 */
	private IURLGenerator $urlGenerator;

	/**
	 * Names the portal's organisation in the head's creator.
	 *
	 * @var SiteOrganisationInterface|null
	 */
	private ?SiteOrganisationInterface $siteOrganisation = null;

	/**
	 * Puts the instance's house style on a portal that follows it.
	 *
	 * @var PortalHouseStyle|null
	 */
	private ?PortalHouseStyle $houseStyle = null;

	/**
	 * Constructor. Wire it with withPortals(), withUrls() and withDressing() before use.
	 *
	 * @param IRequest $request The request.
	 */
	public function __construct(private readonly IRequest $request) {
	}//end __construct()

	/**
	 * Set the resolvers the request is read through.
	 *
	 * @param PortalResolverInterface      $portalResolver Resolves the serving portal.
	 * @param PortalThemeResolverInterface $themeResolver  Maps the portal's theme to a token stylesheet.
	 *
	 * @return static
	 *
	 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.2
	 */
	public function withPortals(PortalResolverInterface $portalResolver, PortalThemeResolverInterface $themeResolver): static {
		$this->portalResolver = $portalResolver;
		$this->themeResolver  = $themeResolver;
		return $this;
	}//end withPortals()

	/**
	 * Set the URL generator and the addressing built on it.
	 *
	 * @param IURLGenerator $urlGenerator Builds the content API base and the logo address.
	 *
	 * @return static
	 *
	 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.2
	 */
	public function withUrls(IURLGenerator $urlGenerator): static {
		$this->urlGenerator = $urlGenerator;
		$this->addressing   = new SiteAddressing(portalResolver: $this->portalResolver, urlGenerator: $urlGenerator);
		return $this;
	}//end withUrls()

	/**
	 * Set the optional organisation and house style of the portal.
	 *
	 * @param SiteOrganisationInterface|null $siteOrganisation Names the portal's organisation in the head's creator.
	 * @param PortalHouseStyle|null          $houseStyle       Puts the instance's house style on a portal that follows it.
	 *
	 * @return static
	 *
	 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.2
	 */
	public function withDressing(?SiteOrganisationInterface $siteOrganisation, ?PortalHouseStyle $houseStyle): static {
		$this->siteOrganisation = $siteOrganisation;
		$this->houseStyle       = $houseStyle;
		return $this;
	}//end withDressing()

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
	public function slug(): string {
		if ($this->requestedSlug !== null) {
			return $this->requestedSlug;
		}

		$slug = (string)(new RequestedPortal())->slug(request: $this->request);
		if ($slug === '') {
			$slug = $this->organisationSlug();
		}

		$this->requestedSlug = $slug;
		return $slug;
	}//end slug()

	/**
	 * The slug of the one published portal of the organisation `?org=` names,
	 * or '' without `?org=` or when no portal resolves for it.
	 *
	 * @return string The slug, or ''.
	 */
	private function organisationSlug(): string {
		$org = trim((string)$this->request->getParam('org', ''));
		if ($org === '') {
			return '';
		}

		try {
			$portal = $this->portalResolver->resolveByOrganisation(organisation: $org);
			return (string)($portal['slug'] ?? '');
		} catch (\Throwable) {
			return '';
		}
	}//end organisationSlug()

	/**
	 * The document language for the standalone shell, never empty.
	 *
	 * `RequestLocale::accepted()` answers '' when the request carries no usable
	 * `Accept-Language`, which is the ordinary case for a bot, a curl, or a
	 * browser with the header stripped. Passing that through would emit
	 * `<html lang="">`, a WCAG 3.1.1 failure that no screenshot shows and no
	 * functional test notices, because the page otherwise renders perfectly.
	 *
	 * @param array<string, mixed>|null $portal The serving portal, or null.
	 *
	 * @return string A non-empty BCP-47 tag.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-request-must-resolve-to-exactly-one-portal-or-to-none
	 */
	public function locale(?array $portal): string {
		// A language the visitor chose with the site's switch wins over the
		// browser's, as it does for the content the site loads.
		$locales = new RequestLocale(request: $this->request);
		$chosen  = $locales->chosen();
		if ($chosen !== '') {
			return $this->portalResolver->chosenLocaleFor(portal: $portal, locale: $chosen);
		}

		$locale = $locales->accepted();
		if ($locale === '') {
			$locale = 'nl';
		}

		return $this->portalResolver->localeFor(portal: $portal, locale: $locale);
	}//end locale()

	/**
	 * The theme of the portal this request names.
	 *
	 * @return SiteShellTheme
	 *
	 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.2
	 */
	public function theme(): SiteShellTheme {
		if ($this->themeOfRequest === null) {
			$this->themeOfRequest = new SiteShellTheme(
				request: $this->request,
				portalResolver: $this->portalResolver,
				themeResolver: $this->themeResolver,
				urlGenerator: $this->urlGenerator,
				slug: $this->slug(),
				houseStyle: $this->houseStyle
			);
		}

		return $this->themeOfRequest;
	}//end theme()

	/**
	 * How page addresses read on this host, for the portal this request names.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-verified-domain-may-serve-the-site-at-its-root-req-srh-001
	 */
	public function addressingOfRequest(): array {
		return $this->addressing->forRequest(request: $this->request, portalSlug: $this->slug());
	}//end addressingOfRequest()

	/**
	 * The route of a path under the site, for the portal this request names.
	 *
	 * @param string $path The path under the site route, or ''.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-verified-domain-may-serve-the-site-at-its-root-req-srh-001
	 */
	public function route(string $path=''): string {
		return $this->addressing->route(request: $this->request, portalSlug: $this->slug(), path: $path);
	}//end route()

	/**
	 * The short address this request's old long address moves to, or null.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/short-paths-for-pages-and-records/specs/portal-settings/spec.md#requirement-old-addresses-must-redirect-to-the-short-path-on-a-root-host-req-srh-007
	 */
	public function shortAddress(): ?string {
		return $this->addressing->shortAddress(request: $this->request, portalSlug: $this->slug());
	}//end shortAddress()

	/**
	 * The canonical address of a route, for the portal this request names.
	 *
	 * @param string $route The route.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-verified-domain-may-serve-the-site-at-its-root-req-srh-001
	 */
	public function canonical(string $route): string {
		return $this->addressing->canonical(request: $this->request, portalSlug: $this->slug(), route: $route);
	}//end canonical()

	/**
	 * The head's `DCTERMS.creator` of a portal: its organisation and type.
	 *
	 * @param array<string, mixed> $portal The serving portal.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-names-its-organisation-type-from-tooi-req-pia-003
	 */
	public function creator(array $portal): string {
		return (new SiteCreator())->content(portal: $portal, organisation: $this->siteOrganisation?->forPortal(portal: $portal));
	}//end creator()
}//end class
