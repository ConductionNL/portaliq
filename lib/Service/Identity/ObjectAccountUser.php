<?php

/**
 * Portaliq Object Account User
 *
 * Finds the Nextcloud user an object account signs in as, or creates it with
 * a password nobody is told (client-account-invitation): the holder sets
 * their own from the mailed link. FirstPassword makes that password.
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

use OCP\IUser;
use OCP\IUserManager;
use Throwable;

/**
 * Finds or creates the Nextcloud user of an object account.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class ObjectAccountUser {
	/**
	 * Constructor.
	 *
	 * @param IUserManager  $users     Finds or creates the user.
	 * @param FirstPassword $passwords The unshared first password.
	 */
	public function __construct(
		private readonly IUserManager $users,
		private readonly FirstPassword $passwords,
	) {
	}//end __construct()

	/**
	 * Find the Nextcloud user, or create it with a password nobody is told:
	 * the holder sets their own from the mailed link. An existing user keeps
	 * its password, name and address.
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

		$user = ($this->create(uid: $uid, password: $this->passwords->random()) ?? $this->createWithPolicy(uid: $uid));
		if ($user === null) {
			return null;
		}

		if ($displayName !== '') {
			$user->setDisplayName($displayName);
		}

		$user->setSystemEMailAddress($uid);

		return ['user' => $user, 'isNew' => true];
	}//end findOrCreate()

	/**
	 * The user with this id, or null.
	 *
	 * @param string $uid The user id.
	 *
	 * @return IUser|null
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	public function find(string $uid): ?IUser {
		if ($uid === '') {
			return null;
		}

		return $this->users->get($uid);
	}//end find()

	/**
	 * Create the user with the password policy's own password, for when the
	 * policy refused the random one (for example: no special character).
	 *
	 * @param string $uid The user id.
	 *
	 * @return IUser|null
	 */
	private function createWithPolicy(string $uid): ?IUser {
		$password = $this->passwords->policy();
		if ($password === null) {
			return null;
		}

		return $this->create(uid: $uid, password: $password);
	}//end createWithPolicy()

	/**
	 * Create the user, or null when Nextcloud refuses.
	 *
	 * @param string $uid      The user id.
	 * @param string $password The first password.
	 *
	 * @return IUser|null
	 */
	private function create(string $uid, string $password): ?IUser {
		try {
			$user = $this->users->createUser($uid, $password);
		} catch (Throwable) {
			return null;
		}

		if (($user instanceof IUser) === false) {
			return null;
		}

		return $user;
	}//end create()
}//end class
