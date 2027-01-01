<?php

/**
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
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use InvalidArgumentException;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\ClientSignInEntry;
use OCA\Portaliq\Service\ClientSignInSettings;
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * The operator's screen for how each client organisation signs in: its
 * identity provider, e-mail domain and since when (portaliq#5772).
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
class ClientSignInSettingsController extends Controller {

	/**
	 * The status a save's error answers with.
	 */
	private const ERROR_STATUS = [
		'no_organisation' => Http::STATUS_NOT_FOUND,
		'save_failed' => Http::STATUS_BAD_GATEWAY,
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest             $request  The request; `update` reads the link's fields from it.
	 * @param PortalAdminScope     $scope    Who may administer which portal.
	 * @param ClientSignInSettings $settings Finds the portal and its client sign-in links.
	 *
	 * @return void
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalAdminScope $scope,
		private readonly ClientSignInSettings $settings,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Every client organisation's sign-in link of the portal's operator organisation.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return JSONResponse 200; 404 for an unknown portal, one without an organisation, or a caller who may not administer it.
	 *
	 * @auth portal-admin Only an operator administrator sets how a client signs
	 *       in: an instance administrator, or a member of the portal's own
	 *       `adminGroups`; any other caller gets the unknown-portal 404
	 *       (PortalAdminScope), so the links are not even read for them.
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	#[NoAdminRequired]
	public function index(string $slug): JSONResponse {
		$portal = $this->administeredPortal(slug: $slug);
		if ($portal === null) {
			return $this->notFound();
		}

		$view = $this->settings->view(portal: $portal);
		if ($view === null) {
			return $this->notFound();
		}

		return new JSONResponse($view);
	}//end index()

	/**
	 * Set one client organisation's link from the request's `clientOrganisation`,
	 * `provider`, `domain` and `since`; an empty provider removes it.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return JSONResponse 200 with every link; 404; 422 with the refused field; 502 `save_failed`.
	 *
	 * @auth portal-admin As index(): checked on the server before anything is
	 *       read or written, so a staff member who is not an operator
	 *       administrator leaves the link unchanged.
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	#[NoAdminRequired]
	public function update(string $slug): JSONResponse {
		$portal = $this->administeredPortal(slug: $slug);
		if ($portal === null) {
			return $this->notFound();
		}

		try {
			$entry = new ClientSignInEntry(input: $this->request->getParams());
		} catch (InvalidArgumentException $refused) {
			return new JSONResponse(['error' => $refused->getMessage()], Http::STATUS_UNPROCESSABLE_ENTITY);
		}

		$result = $this->settings->save(portal: $portal, entry: $entry);
		return new JSONResponse($result, self::ERROR_STATUS[(string)($result['error'] ?? '')] ?? Http::STATUS_OK);
	}//end update()

	/**
	 * The portal with this slug when the caller may administer it, else null:
	 * an instance administrator or a member of the portal's `adminGroups`.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return array<string, mixed>|null
	 */
	private function administeredPortal(string $slug): ?array {
		$portal = $this->settings->portalBySlug(slug: $slug);
		if ($portal !== null && $this->scope->mayAdminister(portal: $portal) === true) {
			return $portal;
		}

		return null;
	}//end administeredPortal()

	/**
	 * The unknown-portal answer, the same for a caller who may not administer it.
	 *
	 * @return JSONResponse
	 */
	private function notFound(): JSONResponse {
		return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
	}//end notFound()
}//end class
