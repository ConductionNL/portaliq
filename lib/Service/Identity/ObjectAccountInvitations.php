<?php

/**
 * Portaliq Object Account Invitations
 *
 * The invitation side of an account a clerk made for a register object's
 * person (client-account-invitation REQ-PIS-OBJ-005, REQ-PIS-OBJ-006): its
 * state on a portal (`none` without an active account in the portal's
 * tenant, `invited` while its user never signed in, `active` after), the
 * set-password mail for a new holder, and sending that mail again.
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
use OCP\IUser;

/**
 * The state and the invitation mail of an object account.
 *
 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
 */
class ObjectAccountInvitations {
	/**
	 * Why a re-send is refused, by the account's state.
	 */
	private const RESEND_REFUSALS = ['none' => 'unknown_account', 'active' => 'already_active'];

	/**
	 * Constructor.
	 *
	 * @param PortalAccountServiceInterface $accounts   Finds the portal account.
	 * @param AccountInvitation             $invitation Mails the set-password link.
	 */
	public function __construct(
		private readonly PortalAccountServiceInterface $accounts,
		private readonly AccountInvitation $invitation,
	) {
	}//end __construct()

	/**
	 * The account's state on this portal.
	 *
	 * @param array<string, mixed> $portal The published portal.
	 * @param IUser                $user   The address's Nextcloud user.
	 *
	 * @return string `none`, `invited` or `active`.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	public function stateOf(array $portal, IUser $user): string {
		$account = $this->accounts->findBySubjectRef($user->getUID());
		if ($account === null
			|| (string)($account['organisation'] ?? '') !== (string)($portal['organisation'] ?? '')
			|| (string)($account['status'] ?? 'active') !== 'active'
		) {
			return 'none';
		}

		if ($this->invitation->isPending(user: $user) === true) {
			return 'invited';
		}

		return 'active';
	}//end stateOf()

	/**
	 * Mail the set-password link to a new holder who never signed in. A mail
	 * that does not leave keeps the account, so staff can send it again.
	 *
	 * @param IUser                $user   The account holder.
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return string `invited`, `active` (signed in before) or `mail_not_sent`.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 */
	public function invite(IUser $user, array $portal): string {
		if ($this->invitation->isPending(user: $user) === false) {
			return 'active';
		}

		if ($this->invitation->send(user: $user, portal: $portal) === false) {
			return 'mail_not_sent';
		}

		return 'invited';
	}//end invite()

	/**
	 * Mail a fresh link to an invited account. Nextcloud keeps one such token
	 * per user, so the earlier link stops working.
	 *
	 * @param array<string, mixed> $portal The published portal.
	 * @param IUser                $user   The account holder.
	 *
	 * @return string `sent`, or `unknown_account`, `already_active`, `mail_not_sent`.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	public function resendTo(array $portal, IUser $user): string {
		$state = $this->stateOf(portal: $portal, user: $user);
		if ($state !== 'invited') {
			return self::RESEND_REFUSALS[$state];
		}

		if ($this->invitation->send(user: $user, portal: $portal) === false) {
			return 'mail_not_sent';
		}

		return 'sent';
	}//end resendTo()

	/**
	 * Mail a fresh set-password link to a holder of this portal who asked
	 * for one from the portal's own sign-in page ("Vergeten?"). An invited
	 * and an active holder both get it: the platform's set-password form is
	 * the reset. Anyone else gets nothing.
	 *
	 * @param array<string, mixed> $portal The portal the holder signs in to.
	 * @param IUser                $user   The Nextcloud user.
	 *
	 * @return bool True when the mail left.
	 *
	 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
	 */
	public function resetFor(array $portal, IUser $user): bool {
		if ($this->stateOf(portal: $portal, user: $user) === 'none') {
			return false;
		}

		return $this->invitation->send(user: $user, portal: $portal);
	}//end resetFor()
}//end class
