<?php

/**
 * Portaliq Client Own Card Controller
 *
 * The signed-in client team member's own card (client-organisation-users
 * REQ-COU-005): name and e-mail from the organisation's account, job and the
 * phone for outages from the contact person the operator keeps for the
 * client. Read-only: nothing on the card is saved from the portal (Q4).
 * The account comes from the bearer and the contact from the account's own
 * server-stamped `contactId` claim, never from the request.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Identity\ClientLinkConfig;
use OCA\Portaliq\Service\Identity\ClientOwnCard;
use OCA\Portaliq\Service\Identity\LinkedRecord;
use OCA\Portaliq\Service\PortalAccountService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Serves the read-only own card of a client team member.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
 */
class ClientOwnCardController extends Controller implements PortalProtected {

	/**
	 * Constructor.
	 *
	 * @param IRequest                       $request  The request.
	 * @param BearerSessionResolverInterface $session  Resolves the bearer to a subject.
	 * @param PortalAccountService           $accounts Reads the signed-in account.
	 * @param PortalResolverInterface        $portals  Resolves the portal of the request, for its client link.
	 * @param LinkedRecord                   $records  Reads the contact person.
	 */
	public function __construct(
		IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalAccountService $accounts,
		private readonly PortalResolverInterface $portals,
		private readonly LinkedRecord $records,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The bearer's own card: every field read-only with where it comes from.
	 *
	 * @return JSONResponse `{fields}` with 200, or 401 without a session, 404 without an account.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function show(): JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(data: ['authenticated' => false], statusCode: Http::STATUS_UNAUTHORIZED);
		}

		$account = $this->accounts->findBySubjectRef(subjectRef: (string)($subject['subjectRef'] ?? ''));
		if ($account === null) {
			return new JSONResponse(data: ['error' => 'not_found'], statusCode: Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse(data: $this->cardOf(account: $account));
	}//end show()

	/**
	 * The card of the account, with its contact read through the portal's client link.
	 *
	 * @param array<string, mixed> $account The signed-in account.
	 *
	 * @return array<string, mixed>
	 */
	private function cardOf(array $account): array {
		$portal = ($this->portals->resolve(request: $this->request) ?? []);
		$card   = new ClientOwnCard();

		return $card->view(
			account: $account,
			source: ['contact' => $this->contactOf(portal: $portal, account: $account), 'fields' => $card->contactFields(portal: $portal)]
		);
	}//end cardOf()

	/**
	 * The contact person the account's client claims name, or null.
	 *
	 * @param array<string, mixed> $portal  The portal, for where the contacts live.
	 * @param array<string, mixed> $account The signed-in account.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @SuppressWarnings(PHPMD.StaticAccess) ClientLinkConfig::fromPortal() is the named constructor of an immutable value
	 *     object, the same one ClientContactLink reads the link with.
	 */
	private function contactOf(array $portal, array $account): ?array {
		$config = ClientLinkConfig::fromPortal(portal: $portal);
		if ($config === null) {
			return null;
		}

		$id = (new ClientOwnCard())->contactIdOf(account: $account, app: $config->app);
		if ($id === '') {
			return null;
		}

		return $this->records->read(link: ['register' => $config->register, 'schema' => $config->contactSchema, 'id' => $id]);
	}//end contactOf()
}//end class
