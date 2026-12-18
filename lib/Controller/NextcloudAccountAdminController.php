<?php

/**
 * Portaliq Nextcloud Account Admin Controller
 *
 * An admin gives an existing Nextcloud user an active `nextcloud`-mode
 * account on a portal from the Accounts page: the HTTP twin of
 * `occ portaliq:account:provision`, through the same provisioner, so nobody
 * needs a shell on the server. Gated by the ADR-023 action `portal.provision`.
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
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCA\Portaliq\Kernel\StaffAction;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use OCP\IUserManager;
use OCP\IUserSession;

/**
 * Provisioning of `nextcloud`-mode portal accounts by staff.
 *
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
class NextcloudAccountAdminController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest                             $request     The request.
	 * @param NextcloudAccountProvisionerInterface $provisioner Writes the account.
	 * @param ActionAuthServiceInterface           $actionAuth  Decides whether this clerk may.
	 * @param IUserSession                         $userSession The staff user making the request.
	 * @param IUserManager                         $users       Reads the user's display name.
	 */
	public function __construct(
		IRequest $request,
		private readonly NextcloudAccountProvisionerInterface $provisioner,
		private readonly ActionAuthServiceInterface $actionAuth,
		private readonly IUserSession $userSession,
		private readonly IUserManager $users,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Give an existing Nextcloud user an active account on a portal.
	 *
	 * @param string $portal        The slug of a published portal that offers the `nextcloud` mode.
	 * @param string $uid           The Nextcloud user id; it becomes the account's subject.
	 * @param string $email         A contact address, or ''.
	 * @param bool   $verifiedEmail True when the admin checked the address with its owner; needs an address.
	 * @param string $audience      The audience of the account.
	 *
	 * @return JSONResponse `{subjectRef, status, isNew}`, or a refusal word.
	 *
	 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
	 *
	 * @SuppressWarnings(PHPMD.BooleanArgumentFlag) -- `verifiedEmail` is a
	 * field of the row, carried to the provisioner as the occ option is.
	 */
	#[NoAdminRequired]
	public function provision(
		string $portal = '',
		string $uid = '',
		string $email = '',
		bool $verifiedEmail = false,
		string $audience = 'client',
	): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		try {
			$this->actionAuth->requireAction(user: $user, action: StaffAction::PROVISION);
		} catch (OCSForbiddenException $exception) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$email = trim($email);
		$uid   = trim($uid);
		// As on the command: the address is vouched for only when the admin
		// names it, never the user's own Nextcloud address.
		if ($verifiedEmail === true && $email === '') {
			return new JSONResponse(['error' => 'verified_needs_email'], Http::STATUS_BAD_REQUEST);
		}

		$audience = trim($audience);
		if ($audience === '') {
			$audience = 'client';
		}

		$answer = $this->provisioner->provision(
			appId: AppIdentity::APP_ID,
			uid: $uid,
			portal: trim($portal),
			audience: $audience,
			organisation: '',
			email: $email,
			displayName: (string)($this->users->get($uid)?->getDisplayName() ?? ''),
			verifiedEmail: $verifiedEmail
		);

		if (is_string($answer) === true) {
			return new JSONResponse(['error' => $answer], self::refusalStatus(refusal: $answer));
		}

		return new JSONResponse($answer);
	}//end provision()

	/**
	 * The HTTP status of a provisioner refusal.
	 *
	 * @param string $refusal The refusal word.
	 *
	 * @return int 404 for what does not exist, 409 for a conflict, 503 when
	 *             OpenRegister is away, 400 otherwise.
	 */
	private static function refusalStatus(string $refusal): int {
		return match ($refusal) {
			'unknown_user', 'unknown_portal' => Http::STATUS_NOT_FOUND,
			'conflict', 'not_active' => Http::STATUS_CONFLICT,
			'unavailable' => Http::STATUS_SERVICE_UNAVAILABLE,
			default => Http::STATUS_BAD_REQUEST,
		};
	}//end refusalStatus()
}//end class
