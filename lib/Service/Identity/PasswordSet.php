<?php

/**
 * Portaliq Password Set
 *
 * The last step of the portal's own password reset: the person opened the
 * mailed link, typed a new password on a portal page, and this checks the
 * link's token and sets the password. The token is Nextcloud's own
 * lost-password verification token (see PasswordSetupLink), so its expiry,
 * its single use and its tie to the address stay the platform's.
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
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCP\HintException;
use OCP\IUser;
use OCP\IUserManager;
use OCP\Security\VerificationToken\IVerificationToken;
use OCP\Security\VerificationToken\InvalidTokenException;

/**
 * Checks a set-password token and sets the new password.
 *
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
class PasswordSet {

	/**
	 * The link is not valid (unknown account, expired, used or wrong token).
	 */
	public const INVALID = 'invalid';

	/**
	 * The platform's password policy refused the new password.
	 */
	public const REFUSED = 'refused';

	/**
	 * The password is set.
	 */
	public const DONE = 'done';

	/**
	 * Constructor.
	 *
	 * @param IUserManager       $users  Finds the account.
	 * @param IVerificationToken $tokens Checks and removes the token.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	public function __construct(
		private readonly IUserManager $users,
		private readonly IVerificationToken $tokens,
	) {
	}//end __construct()

	/**
	 * Set the password when the token is good.
	 *
	 * A refused password leaves the token alone, so the person can try again
	 * with the same link; a set password uses it up.
	 *
	 * @param string $userId   The account named in the link.
	 * @param string $token    The token in the link.
	 * @param string $password The new password.
	 *
	 * @return string One of INVALID, REFUSED or DONE.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	public function apply(string $userId, string $token, string $password): string {
		$user = $this->users->get($userId);
		if ($user === null || $token === '' || $password === '') {
			return self::INVALID;
		}

		if ($this->tokenIsGood(user: $user, token: $token) === false) {
			return self::INVALID;
		}

		if ($this->passwordTaken(user: $user, password: $password) === false) {
			return self::REFUSED;
		}

		$this->tokens->delete(token: $token, user: $user, subject: PasswordSetupLink::SUBJECT);

		return self::DONE;
	}//end apply()

	/**
	 * Whether the token was made for this account and is still good.
	 *
	 * @param IUser  $user  The account named in the link.
	 * @param string $token The token in the link.
	 *
	 * @return bool True when the token checks out.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	private function tokenIsGood(IUser $user, string $token): bool {
		try {
			// The same subject and address prefix PasswordSetupLink made it with.
			$this->tokens->check(
				token: $token,
				user: $user,
				subject: PasswordSetupLink::SUBJECT,
				passwordPrefix: (string)($user->getEMailAddress() ?? ''),
				expiresWithLogin: true
			);
		} catch (InvalidTokenException) {
			return false;
		}

		return true;
	}//end tokenIsGood()

	/**
	 * Whether Nextcloud accepted the new password.
	 *
	 * @param IUser  $user     The account.
	 * @param string $password The new password.
	 *
	 * @return bool False when the password is refused.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	private function passwordTaken(IUser $user, string $password): bool {
		try {
			return $user->setPassword($password) !== false;
		} catch (HintException) {
			return false;
		}
	}//end passwordTaken()
}//end class
