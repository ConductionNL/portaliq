<?php

/**
 * Portaliq Account Invitation
 *
 * Mails an account holder the link to set their own password
 * (client-account-invitation REQ-PIS-OBJ-005): Nextcloud's own set-password
 * link inside the portal's `password-setup` mail. Staff never see the link.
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

use OCA\Portaliq\Kernel\Contracts\PortalIdentityMailerInterface;
use OCP\IUser;

/**
 * Mails a user the set-password link for a portal.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
 */
class AccountInvitation {
	/**
	 * Constructor.
	 *
	 * @param PasswordSetupLink    $links  Makes Nextcloud's set-password link.
	 * @param PortalIdentityMailer $mailer Mails it.
	 */
	public function __construct(
		private readonly PasswordSetupLink $links,
		private readonly PortalIdentityMailer $mailer,
	) {
	}//end __construct()

	/**
	 * Mail the user a fresh set-password link that names the portal.
	 *
	 * @param IUser                $user   The account holder, with an address.
	 * @param array<string, mixed> $portal The portal they sign in to.
	 *
	 * @return bool True when the mail left; false when the user has no
	 *              address or the mail did not leave.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 */
	public function send(IUser $user, array $portal): bool {
		$link = $this->links->linkFor(user: $user, portalHost: $this->portalHost(portal: $portal));
		if ($link === '') {
			return false;
		}

		return $this->mailer->send(
			template: PortalIdentityMailerInterface::TEMPLATE_PASSWORD_SETUP,
			email: (string)($user->getEMailAddress() ?? ''),
			secret: $link,
			organisation: (string)($portal['organisation'] ?? ''),
			portal: $portal
		);
	}//end send()

	/**
	 * The portal's own host: its first verified domain with a valid hostname, or ''.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return string The host, or '' when the portal has none (the link then stays Nextcloud's).
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 */
	private function portalHost(array $portal): string {
		foreach ((array)($portal['domains'] ?? []) as $domain) {
			if (is_array($domain) === false || ($domain['verified'] ?? false) !== true) {
				continue;
			}

			$host = (string)($domain['hostname'] ?? '');
			if (preg_match('/^[A-Za-z0-9]([A-Za-z0-9.-]{0,251}[A-Za-z0-9])?$/', $host) === 1) {
				return strtolower($host);
			}
		}

		return '';
	}//end portalHost()

	/**
	 * Whether the user still has to set a password: never signed in.
	 *
	 * @param IUser $user The account holder.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 */
	public function isPending(IUser $user): bool {
		return $user->getLastLogin() === 0;
	}//end isPending()
}//end class
