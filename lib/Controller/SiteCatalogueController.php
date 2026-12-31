<?php

/**
 * Portaliq Site Catalogue Controller
 *
 * The featured subjects and the open-information counts of the public site's
 * home page, answered on the site's own origin (site-reads-catalog-same-origin).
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
 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Service\Cms\SiteCatalogueRead;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Public, read-only answers over opencatalogi's themes and publications.
 *
 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
 */
class SiteCatalogueController extends Controller {

	/**
	 * @param string            $appName The app id.
	 * @param IRequest          $request The request.
	 * @param SiteCatalogueRead $read    The catalogue read.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly SiteCatalogueRead $read,
	) {
		parent::__construct(appName: $appName, request: $request);
	}//end __construct()

	/**
	 * The subjects, featured ones when asked.
	 *
	 * @return JSONResponse The list, or 503 when opencatalogi does not answer.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 240, period: 60)]
	public function subjects(): JSONResponse {
		return $this->answer(path: SiteCatalogueRead::THEMES);
	}//end subjects()

	/**
	 * One subject by its slug.
	 *
	 * @param string $slug The subject's slug.
	 *
	 * @return JSONResponse The subject, 404 when it is unknown or not public, or 503 when it cannot be read.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 240, period: 60)]
	public function subject(string $slug): JSONResponse {
		return $this->answer(path: SiteCatalogueRead::THEMES . '/' . $slug, routeKey: 'slug');
	}//end subject()

	/**
	 * The publications search the counts are read from.
	 *
	 * @return JSONResponse The answer, or 503 when opencatalogi does not answer.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 240, period: 60)]
	public function publications(): JSONResponse {
		return $this->answer(path: SiteCatalogueRead::PUBLICATIONS);
	}//end publications()

	/**
	 * One publication by its id or slug, for the publication page.
	 *
	 * @param string $id The publication's id or slug.
	 *
	 * @return JSONResponse The publication, 404 when it is unknown or not public, 410 when withdrawn, or 503 when it cannot be read.
	 *
	 * @spec openspec/changes/woo-search-reads-same-origin/specs/portal-federated-search/spec.md#requirement-the-woo-search-reads-publications-from-the-sites-own-origin
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 240, period: 60)]
	public function publication(string $id): JSONResponse {
		return $this->answer(path: SiteCatalogueRead::PUBLICATIONS . '/' . $id, routeKey: 'id');
	}//end publication()

	/**
	 * The documents of one publication, for the publication page.
	 *
	 * @param string $id The publication's id or slug.
	 *
	 * @return JSONResponse The attachments, 404 when the publication is unknown or not public, or 503 when they cannot be read.
	 *
	 * @spec openspec/changes/woo-search-reads-same-origin/specs/portal-federated-search/spec.md#requirement-the-woo-search-reads-publications-from-the-sites-own-origin
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 240, period: 60)]
	public function attachments(string $id): JSONResponse {
		return $this->answer(path: SiteCatalogueRead::PUBLICATIONS . '/' . $id . '/attachments', routeKey: 'id');
	}//end attachments()

	/**
	 * Read one list with the visitor's query.
	 *
	 * The route's own parameter is part of the path, so it is not passed on as a filter as well:
	 * a plain field name now passes as one, and `id=<publication>` would filter the attachments list.
	 *
	 * @param string $path     THEMES or PUBLICATIONS, or one of them and a plain id.
	 * @param string $routeKey The route parameter already in the path, or '' for a list.
	 *
	 * @return JSONResponse The answer.
	 */
	private function answer(string $path, string $routeKey=''): JSONResponse {
		$query = $this->request->getParams();
		unset($query[$routeKey]);
		$read = $this->read->read(path: $path, query: $query);
		if ($read['status'] === Http::STATUS_NOT_FOUND) {
			return new JSONResponse(data: ['message' => 'not found'], statusCode: Http::STATUS_NOT_FOUND);
		}

		if ($read['status'] === Http::STATUS_GONE) {
			return new JSONResponse(data: $read['body'], statusCode: Http::STATUS_GONE);
		}

		if ($read['status'] !== 200) {
			return new JSONResponse(data: ['message' => 'unavailable'], statusCode: Http::STATUS_SERVICE_UNAVAILABLE);
		}

		return new JSONResponse(data: $read['body']);
	}//end answer()
}//end class
