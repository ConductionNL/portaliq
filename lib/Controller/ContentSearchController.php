<?php

/**
 * Portaliq Content Search Controller
 *
 * The public search of the headless content API: `GET /api/content/search`,
 * scoped to the serving portal, answered from OpenRegister's object search.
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
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\PortalSearch;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Serves a portal's public search.
 *
 * An unknown portal answers the shared 404 of every content endpoint, so the
 * search never becomes the one route that tells which hosts are claimed. A
 * search that cannot run answers 503, never an empty list: a broken
 * deployment must not read as a portal with nothing on it.
 *
 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */
class ContentSearchController extends Controller {
	use PublicContentGate;
	use BearerCachedJson;

	/**
	 * Constructor.
	 *
	 * @param string                         $appName     The app id.
	 * @param IRequest                       $request     The request.
	 * @param PortalResolverInterface        $resolver    Resolves the serving portal.
	 * @param BearerSessionResolverInterface $session     Resolves the caller's portal session for the content gate.
	 * @param PortalSearch                   $portalSearch Runs the search through OpenRegister.
	 * @param IUserSession                   $userSession Tells a signed-in Nextcloud user from a visitor.
	 *
	 * @return void
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly PortalResolverInterface $resolver,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalSearch $portalSearch,
		private readonly IUserSession $userSession,
	) {
		parent::__construct(appName: $appName, request: $request);
	}//end __construct()

	/**
	 * One page of the resolved portal's public search.
	 *
	 * The term, page and limit are read as `_search`, `_page` and `_limit`,
	 * the names OpenRegister's own search takes.
	 *
	 * @param string|null $portal Explicit portal slug, for a consumer not using the host.
	 *
	 * @return JSONResponse `{results, total, page, pages, limit}`, a 401/403 refusal, 404, or 503.
	 *
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-the-search-endpoint-must-be-publicly-cacheable-and-rate-limited
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function search(?string $portal = null): JSONResponse {
		$resolved = $this->permittedPortal(portal: $portal);
		if ($resolved instanceof JSONResponse) {
			return $resolved;
		}

		$answer = $this->portalSearch->search(
			portal: (string)($resolved['slug'] ?? ''),
			term: $this->textParam(name: '_search'),
			page: $this->intParam(name: '_page'),
			limit: $this->intParam(name: '_limit'),
		);
		if ($answer === null) {
			$response = new JSONResponse(['error' => 'search_unavailable'], Http::STATUS_SERVICE_UNAVAILABLE);
			$response->addHeader('Cache-Control', 'private, no-store');

			return $response;
		}

		// A signed-in Nextcloud user (an editor) is searched under their own
		// rights; the published filter keeps drafts out, but their answer is
		// never pooled with the visitors' at a cache.
		if ($this->userSession->isLoggedIn() === true) {
			$response = new JSONResponse($answer);
			$response->addHeader('Cache-Control', 'private, no-store');

			return $response;
		}

		return $this->publicJson(payload: $answer);
	}//end search()

	/**
	 * A text query parameter, '' when absent or not text.
	 *
	 * @param string $name The parameter.
	 *
	 * @return string
	 */
	private function textParam(string $name): string {
		$value = $this->request->getParam($name);
		if (is_string($value) === false) {
			return '';
		}

		return $value;
	}//end textParam()

	/**
	 * A whole-number query parameter, null when absent or not a number.
	 *
	 * @param string $name The parameter.
	 *
	 * @return int|null
	 */
	private function intParam(string $name): ?int {
		$value = $this->request->getParam($name);
		if (is_numeric($value) === false) {
			return null;
		}

		return (int)$value;
	}//end intParam()
}//end class
