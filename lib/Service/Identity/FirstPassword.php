<?php

/**
 * Portaliq First Password
 *
 * The password a new object account's Nextcloud user is created with, which
 * nobody is told: the holder sets their own from the mailed link
 * (client-account-invitation). A random one first; when the instance's
 * password policy refuses it, the policy's own.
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
use OCP\Security\Events\GenerateSecurePasswordEvent;
use OCP\Security\ISecureRandom;

/**
 * Makes the unshared first password of a new user.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class FirstPassword {
	/**
	 * The length of a random first password.
	 */
	private const LENGTH = 16;

	/**
	 * Constructor.
	 *
	 * @param ISecureRandom         $random Makes the random password.
	 * @param IEventDispatcher|null $events Asks the password policy for its own.
	 */
	public function __construct(
		private readonly ISecureRandom $random,
		private readonly ?IEventDispatcher $events = null,
	) {
	}//end __construct()

	/**
	 * A random password.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	public function random(): string {
		return $this->random->generate(self::LENGTH, ISecureRandom::CHAR_HUMAN_READABLE);
	}//end random()

	/**
	 * A password the instance's password policy accepts, or null when no
	 * policy answers. The password_policy app answers
	 * GenerateSecurePasswordEvent with a password that meets its rules.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	public function policy(): ?string {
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
	}//end policy()
}//end class
