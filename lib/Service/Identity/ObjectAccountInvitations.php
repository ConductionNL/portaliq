<?php

/**
 * Portaliq Object Account Invitations
 *
 * The state of the account a clerk made for a register object's person, and
 * the clerk's "send the invitation again" (client-account-invitation
 * REQ-PIS-OBJ-006): `none` without an account on the portal, `invited` while
 * its user never signed in, `active` after.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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
 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCP\IUserManager;
use OCP\Security\RateLimiting\ILimiter;
use OCP\Security\RateLimiting\IRateLimitExceededException;

/**
 * Reads the state of an object account and sends its invitation again.
 *
 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
 */
class ObjectAccountInvitations {
	/**
	 * Re-sends per address per period.
	 */
	private const RESEND_LIMIT = 3;

	/**
	 * The re-send period, in seconds.
	 */
	private const RESEND_PERIOD = 3600;

	/**
	 * Constructor.
	 *
	 * @param PortalAccountServiceInterface $accounts   Finds the portal account.
	 * @param IUserManager                  $users      Finds the Nextcloud user.
	 * @param AccountInvitation             $invitation Mails the set-password link.
	 * @param ILimiter                      $limiter    Nextcloud's rate limiter.
	 */
	public function __construct(
		private readonly PortalAccountServiceInterface $accounts,
		private readonly IUserManager $users,
		private readonly AccountInvitation $invitation,
		private readonly ILimiter $limiter,
	) {
	}//end __construct()

	/**
	 * The account's state on this portal.
	 *
	 * @param array<string, mixed> $portal The published portal.
	 * @param string               $email  The person's address (the user id).
	 *
	 * @return string `none`, `invited` or `active`.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	public function state(array $portal, string $email): string {
		$uid = strtolower(trim($email));
		if ($uid === '') {
			return 'none';
		}

		$user = $this->users->get($uid);
		$account = $this->accounts->findBySubjectRef($uid);
		if ($user === null || $account === null
			|| (string)($account['organisation'] ?? '') !== (string)($portal['organisation'] ?? '')
			|| (string)($account['status'] ?? 'active') !== 'active'
		) {
			return 'none';
		}

		if ($this->invitation->isPending(user: $user) === true) {
			return 'invited';
		}

		return 'active';
	}//end state()

	/**
	 * Mail a fresh set-password link to an invited account. Nextcloud keeps
	 * one such token per user, so the earlier link stops working.
	 *
	 * @param array<string, mixed> $portal The published portal.
	 * @param string               $email  The person's address.
	 *
	 * @return string `sent`, or a refusal: `unknown_account`, `already_active`,
	 *                `throttled`, `mail_not_sent`.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	public function resend(array $portal, string $email): string {
		$state = $this->state(portal: $portal, email: $email);
		if ($state === 'none') {
			return 'unknown_account';
		}

		if ($state === 'active') {
			return 'already_active';
		}

		$uid = strtolower(trim($email));
		try {
			$this->limiter->registerAnonRequest('portaliq-account-resend', self::RESEND_LIMIT, self::RESEND_PERIOD, 'address:'.hash('sha256', $uid));
		} catch (IRateLimitExceededException) {
			return 'throttled';
		}

		$user = $this->users->get($uid);
		if ($user === null || $this->invitation->send(user: $user, portal: $portal) === false) {
			return 'mail_not_sent';
		}

		return 'sent';
	}//end resend()
}//end class
