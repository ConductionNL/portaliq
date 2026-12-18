<?php

/**
 * Portaliq Object Account User
 *
 * Finds the Nextcloud user an object account signs in as, or creates it with
 * a random password nobody is told (client-account-invitation): the holder
 * sets their own from the mailed link. When the instance's password policy
 * refuses the random password, the policy's own is used.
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
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCP\EventDispatcher\IEventDispatcher;
use OCP\IUser;
use OCP\IUserManager;
use OCP\Security\Events\GenerateSecurePasswordEvent;
use OCP\Security\ISecureRandom;
use Throwable;

/**
 * Finds or creates the Nextcloud user of an object account.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class ObjectAccountUser {
	/**
	 * The length of the first password, which nobody is told.
	 */
	private const PASSWORD_LENGTH = 16;

	/**
	 * Constructor.
	 *
	 * @param IUserManager          $users  Finds or creates the user.
	 * @param ISecureRandom         $random Makes the unshared first password.
	 * @param IEventDispatcher|null $events Asks the password policy for a password.
	 */
	public function __construct(
		private readonly IUserManager $users,
		private readonly ISecureRandom $random,
		private readonly ?IEventDispatcher $events = null,
	) {
	}//end __construct()

	/**
	 * Find the Nextcloud user, or create it with a random password nobody is told:
	 * the holder sets their own from the mailed link.
	 *
	 * An existing user keeps its password, name and address.
	 *
	 * @param string $uid         The user id (the lower-cased address).
	 * @param string $displayName The name for a new user.
	 *
	 * @return array{user: IUser, isNew: bool}|null The user and whether this call created it,
	 *                                              or null when it could not be created.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	public function findOrCreate(string $uid, string $displayName): ?array {
		$existing = $this->users->get($uid);
		if ($existing !== null) {
			return ['user' => $existing, 'isNew' => false];
		}

		$password = $this->random->generate(self::PASSWORD_LENGTH, ISecureRandom::CHAR_HUMAN_READABLE);
		try {
			$user = $this->users->createUser($uid, $password);
		} catch (Throwable $exception) {
			// The password_policy app refuses it (for example: no special character); use its own.
			$password = $this->policyPassword();
			if ($password === null) {
				return null;
			}

			try {
				$user = $this->users->createUser($uid, $password);
			} catch (Throwable $again) {
				return null;
			}
		}

		if (($user instanceof IUser) === false) {
			return null;
		}

		if ($displayName !== '') {
			$user->setDisplayName($displayName);
		}

		$user->setSystemEMailAddress($uid);

		return ['user' => $user, 'isNew' => true];
	}//end findOrCreate()

	/**
	 * A password the instance's password policy accepts, or null when no policy answers.
	 *
	 * The password_policy app answers GenerateSecurePasswordEvent with a password that meets its rules.
	 *
	 * @return string|null
	 */
	private function policyPassword(): ?string {
		if ($this->events === null) {
			return null;
		}

		$event = new GenerateSecurePasswordEvent();
		$this->events->dispatchTyped($event);
		$password = $event->getPassword();
		if (is_string($password) === false || $password === '') {
			return null;
		}

		return $password;
	}//end policyPassword()
}//end class
