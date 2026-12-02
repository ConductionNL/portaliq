<?php

/**
 * Keeps the addresses of the retired WOO bundle answering.
 *
 * The app once served a vendored single-page site at `/woo`. Its public
 * surface is now authored portal content, and the bundle is gone. Residents
 * still hold links to `/woo/...`, so every such path redirects to the place
 * RetiredBundleAddress gives it on the authored site, instead of 404ing.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Service\RetiredBundleAddress;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\IAppConfig;
use OCP\IRequest;
use OCP\IURLGenerator;

/**
 * Redirects a path of the retired WOO bundle to the authored site.
 *
 * @spec openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-vendored-bundle-must-leave-the-repository
 */
class RetiredBundleController extends Controller {

	/**
	 * The app setting naming the portal whose site answers on the old `/woo`
	 * paths.
	 */
	public const PORTAL_SETTING = 'bundled_site_portal_woo';

	/**
	 * The portal used when the setting is empty: the example site that
	 * authors the bundle's public surface.
	 */
	public const DEFAULT_PORTAL = 'open-publicaties';

	/**
	 * HTTP 302 Found: the address moved, the request did not change meaning.
	 */
	private const STATUS_FOUND = 302;

	/**
	 * Constructor.
	 *
	 * @param string        $appName      The app id.
	 * @param IRequest      $request      The request.
	 * @param IAppConfig    $appConfig    Names the portal the old paths go to.
	 * @param IURLGenerator $urlGenerator Builds the authored site's address.
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly IAppConfig $appConfig,
		private readonly IURLGenerator $urlGenerator,
	) {
		parent::__construct(appName: $appName, request: $request);
	}//end __construct()

	/**
	 * Redirect `/woo` or `/woo/{path}` to the authored site.
	 *
	 * A public address, so the rate limit below is a runaway ceiling, not a
	 * gate.
	 *
	 * @param string $path The path under `/woo`, empty for `/woo` itself.
	 *
	 * @return RedirectResponse
	 *
	 * @spec openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-authored-portal-must-answer-on-the-paths-the-bundle-answered-on
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 120, period: 60)]
	public function redirect(string $path = ''): RedirectResponse {
		$response = new RedirectResponse($this->authoredSiteAddress(path: $path));
		$response->setStatus(self::STATUS_FOUND);

		return $response;
	}//end redirect()

	/**
	 * The authored site's address for a path of the retired bundle, keeping
	 * the query string and naming the portal when the query does not already.
	 *
	 * @param string $path The path under `/woo`.
	 *
	 * @return string The address.
	 *
	 * @spec openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-authored-portal-must-answer-on-the-paths-the-bundle-answered-on
	 */
	private function authoredSiteAddress(string $path): string {
		$route = (new RetiredBundleAddress())->siteRoute(path: $path);
		$address = $this->urlGenerator->linkToRoute('portaliq.portalPage.site');
		if ($route !== RetiredBundleAddress::HOME) {
			$address = $this->urlGenerator->linkToRoute(
				'portaliq.portalPage.sitePath',
				['path' => ltrim($route, '/')]
			);
		}

		$query = [];
		parse_str((string)parse_url($this->request->getRequestUri(), PHP_URL_QUERY), $query);
		if (isset($query['portal']) === false) {
			$query['portal'] = $this->portal();
		}

		return $address . '?' . http_build_query($query);
	}//end authoredSiteAddress()

	/**
	 * The portal the old paths go to: the configured one, or the default.
	 *
	 * @return string The portal slug.
	 */
	private function portal(): string {
		$portal = trim($this->appConfig->getValueString($this->appName, self::PORTAL_SETTING, ''));
		if ($portal === '') {
			return self::DEFAULT_PORTAL;
		}

		return $portal;
	}//end portal()
}//end class
