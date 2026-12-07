<?php

/**
 * Portaliq portal home page controller
 *
 * The admin read behind the "Home page" report on a portal's own page: does
 * this portal have a published page at its root, and if not, which of the two
 * configuration errors applies.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-without-a-published-home-page-must-be-reported-as-a-configuration-error
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalHomePageInterface;
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Reports whether one portal has a home page.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-without-a-published-home-page-must-be-reported-as-a-configuration-error
 */
class PortalHomePageController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalHomePageInterface $homePage The portal's root-route state.
	 * @param PortalAdminScope $scope Who may administer which portal.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalHomePageInterface $homePage,
		private readonly PortalAdminScope $scope,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Whether the portal has a published page at its root.
	 *
	 * An unknown slug answers `missing`, the same as a known portal with no
	 * page at `/`. That is deliberate: the caller is the administrator's own
	 * portal page, which already holds the portal, and resolving the portal
	 * again would add a read that changes no answer this report gives.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return JSONResponse `homePage`: the state, the route, and the page it
	 *                      names when there is one.
	 *
	 * @auth portal-admin an instance administrator, or a member of the portal's
	 *       own admin groups, who opens this report on the portal's page and
	 *       already lists its draft pages there. This read says whether a DRAFT
	 *       page exists at a route, the existence oracle the public content API
	 *       withholds, so everyone else gets not-found.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-without-a-published-home-page-must-be-reported-as-a-configuration-error
	 */
	#[NoAdminRequired]
	public function index(string $slug): JSONResponse {
		if ($this->scope->mayAdministerSlug(slug: $slug) === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse(['homePage' => $this->homePage->verdict(slug: $slug)]);
	}//end index()
}//end class
