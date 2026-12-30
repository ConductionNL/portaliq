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

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\ClientSignInSettings;
use OCA\Portaliq\Service\PortalSlugLookup;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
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
	 * Constructor.
	 *
	 * @param IRequest                        $request  The request.
	 * @param ClientSignInSettings            $settings The client sign-in links.
	 * @param ScopedCollectionReaderInterface $reader   Finds the portal by slug.
	 * @param PortalAdminScope                $scope    Who may administer which portal.
	 *
	 * @return void
	 */
	public function __construct(
		IRequest $request,
		private readonly ClientSignInSettings $settings,
		private readonly ScopedCollectionReaderInterface $reader,
		private readonly PortalAdminScope $scope,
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
		$view   = null;
		if ($portal !== null) {
			$view = $this->settings->view(portal: $portal);
		}

		if ($view === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse($view);
	}//end index()

	/**
	 * Set one client organisation's link; an empty provider removes it.
	 *
	 * @param string $slug               The portal slug.
	 * @param string $clientOrganisation The client organisation.
	 * @param string $provider           The identity provider, '' to remove the link.
	 * @param string $domain             The e-mail domain, or ''.
	 * @param string $since              The date it applies from (YYYY-MM-DD), or ''.
	 *
	 * @return JSONResponse 200 with every link; 404; 422 for an invalid field; 502 `save_failed`.
	 *
	 * @auth portal-admin As index(): checked on the server before anything is
	 *       read or written, so a staff member who is not an operator
	 *       administrator leaves the link unchanged.
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	#[NoAdminRequired]
	public function update(string $slug, string $clientOrganisation = '', string $provider = '', string $domain = '', string $since = ''): JSONResponse {
		$portal = $this->administeredPortal(slug: $slug);
		if ($portal === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		$result = $this->settings->save(
			portal: $portal,
			clientOrganisation: $clientOrganisation,
			provider: $provider,
			domain: $domain,
			since: $since
		);
		$status = match ($result['error'] ?? null) {
			null => Http::STATUS_OK,
			'no_organisation' => Http::STATUS_NOT_FOUND,
			'save_failed' => Http::STATUS_BAD_GATEWAY,
			default => Http::STATUS_UNPROCESSABLE_ENTITY,
		};

		return new JSONResponse($result, $status);
	}//end update()

	/**
	 * The portal with this slug when the caller may administer it, else null.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	private function administeredPortal(string $slug): ?array {
		$portal = (new PortalSlugLookup(reader: $this->reader))->find(slug: $slug);
		if ($portal === null || $this->scope->mayAdminister(portal: $portal) === false) {
			return null;
		}

		return $portal;
	}//end administeredPortal()
}//end class
