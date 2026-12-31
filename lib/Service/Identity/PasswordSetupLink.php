<?php

/**
 * Portaliq Password Setup Link
 *
 * The link a new account holder opens to set their own Nextcloud password
 * (client-account-invitation REQ-PIS-OBJ-005). It is Nextcloud's own
 * lost-password link, made with the same verification token Nextcloud's
 * LostController makes, so the set-password form, its expiry and its
 * single use are Nextcloud's and not a parallel mechanism.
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
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Service\RetiredBundleAddress;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\Security\VerificationToken\IVerificationToken;

/**
 * Makes a Nextcloud set-password link for a user.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
 */
class PasswordSetupLink {

	/**
	 * The token subject Nextcloud's lost-password form checks.
	 */
	public const SUBJECT = 'lostpassword';

	/**
	 * Constructor.
	 *
	 * @param IVerificationToken $tokens Makes and stores the token.
	 * @param IURLGenerator      $urls   Builds the absolute link.
	 */
	public function __construct(
		private readonly IVerificationToken $tokens,
		private readonly IURLGenerator $urls,
	) {
	}//end __construct()

	/**
	 * A fresh set-password link for the user. A new link replaces an earlier
	 * one: Nextcloud keeps one lost-password token per user.
	 *
	 * @param IUser  $user       The account holder.
	 * @param string $portalHost The portal's own host. When given, the link opens the portal's sign-in
	 *                           card there (`/mijn#resetUser=&resetToken=`) instead of Nextcloud's form.
	 *
	 * @return string The absolute link, or '' when the user has no address
	 *                (Nextcloud's form ties the token to the address).
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 */
	public function linkFor(IUser $user, string $portalHost = ''): string {
		$email = (string)($user->getEMailAddress() ?? '');
		if ($email === '') {
			return '';
		}

		// The same subject and prefix as LostController::sendEmail, so the
		// form at core.lost.resetform accepts it and a sign-in expires it.
		$token = $this->tokens->create(user: $user, subject: self::SUBJECT, passwordPrefix: $email);

		if ($portalHost !== '') {
			return $this->portalLink(portalHost: $portalHost, user: $user, token: $token);
		}

		return $this->urls->linkToRouteAbsolute(
			routeName: 'core.lost.resetform',
			arguments: ['userId' => $user->getUID(), 'token' => $token]
		);
	}//end linkFor()

	/**
	 * The link that opens the portal's own sign-in card.
	 *
	 * @param string $portalHost The portal's host.
	 * @param IUser  $user       The account holder.
	 * @param string $token      The reset token.
	 *
	 * @return string The absolute link.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 */
	private function portalLink(string $portalHost, IUser $user, string $token): string {
		return 'https://'.$portalHost.RetiredBundleAddress::OWN_AREA.'#'.http_build_query(
			data: ['resetUser' => $user->getUID(), 'resetToken' => $token]
		);
	}//end portalLink()
}//end class
