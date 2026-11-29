<?php

/**
 * Portaliq Portal Admin List Controller
 *
 * The rows of the Portals admin list for a user who is not an instance
 * administrator: only the portals that user may administer.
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
 * @spec openspec/changes/operate-portals-per-organisation/tasks.md#t12
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Service\Tenancy\AdministrablePortals;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Answers the Portals admin list with the portals the caller may administer.
 *
 * @spec openspec/changes/operate-portals-per-organisation/tasks.md#t12
 */
class PortalAdminListController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param string               $appName The app name.
	 * @param IRequest             $request The request.
	 * @param AdministrablePortals $portals The portals the caller may administer.
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly AdministrablePortals $portals,
	) {
		parent::__construct(appName: $appName, request: $request);
	}//end __construct()

	/**
	 * The portals the caller may administer, optionally narrowed by `status`
	 * and a search term `_search`.
	 *
	 * @return JSONResponse `{results: [portal], total: int}`.
	 *
	 * @auth portal-admin every row passes PortalAdminScope::mayAdminister: an
	 *       instance administrator sees all, a member of a portal's own
	 *       `adminGroups` sees that portal, anyone else sees none
	 *
	 * @spec openspec/changes/operate-portals-per-organisation/tasks.md#t12
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): JSONResponse {
		$rows = $this->portals->forCurrentUser(
			status: self::text(value: $this->request->getParam('status', '')),
			search: self::text(value: $this->request->getParam('_search', ''))
		);

		return new JSONResponse(['results' => $rows, 'total' => count($rows)]);
	}//end index()

	/**
	 * A request parameter as a trimmed string; anything but a string is empty.
	 *
	 * @param mixed $value The parameter.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/changes/operate-portals-per-organisation/tasks.md#t12
	 */
	private static function text(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end text()
}//end class
