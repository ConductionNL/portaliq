<?php

/**
 * Portaliq Own Sign-In Security
 *
 * How the bearer's own sign-in is protected, for the account page's
 * Beveiliging card (board conduction/PtAccount): the way in, whether a
 * second step is on and where to manage it. Only a Nextcloud sign-in names
 * a Nextcloud user, so only that way in answers the second step; every
 * other way in says `unknown`.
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
 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCP\Authentication\TwoFactorAuth\IRegistry;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserManager;
use Throwable;

/**
 * Reads the bearer's own sign-in protection.
 *
 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
 */
class OwnSignInSecurity {

	/**
	 * The way in whose subject is a Nextcloud user id.
	 */
	public const NEXTCLOUD = 'nextcloud';

	/**
	 * Providers that are no second step of their own.
	 */
	private const NOT_A_STEP = ['backup_codes'];

	/**
	 * Constructor.
	 *
	 * @param IRegistry     $registry Which second steps a user has enabled.
	 * @param IUserManager  $users    Finds the Nextcloud user.
	 * @param IURLGenerator $urls     Builds the address of Nextcloud's own security settings.
	 */
	public function __construct(
		private readonly IRegistry $registry,
		private readonly IUserManager $users,
		private readonly IURLGenerator $urls,
	) {
	}//end __construct()

	/**
	 * The protection of this subject's sign-in.
	 *
	 * @param array<string, mixed> $subject The bearer's subject.
	 *
	 * @return array{wayIn: string, secondStep: string, manageUrl: string|null, signedInAt: int}
	 *
	 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
	 */
	public function protectionOf(array $subject): array {
		$wayIn = (string)($subject['provider'] ?? '');
		if ($wayIn === '') {
			$wayIn = (string)($subject['wayIn'] ?? '');
		}
		$user  = $this->nextcloudUserOf(subject: $subject);

		return [
			'wayIn' => $wayIn,
			'secondStep' => $this->secondStepOf(user: $user),
			'manageUrl' => $this->manageUrlFor(user: $user),
			'signedInAt' => (int)($subject['authTime'] ?? 0),
		];
	}//end protectionOf()

	/**
	 * The Nextcloud user behind a Nextcloud sign-in, else null.
	 *
	 * @param array<string, mixed> $subject The bearer's subject.
	 *
	 * @return IUser|null
	 */
	private function nextcloudUserOf(array $subject): ?IUser {
		$uid = (string)($subject['subjectRef'] ?? '');
		if (($subject['provider'] ?? '') !== self::NEXTCLOUD || $uid === '') {
			return null;
		}

		return $this->users->get($uid);
	}//end nextcloudUserOf()

	/**
	 * `on` when a real second step is enabled, `off` when none is, `unknown`
	 * without a Nextcloud user or when the registry cannot say.
	 *
	 * @param IUser|null $user The Nextcloud user, or null.
	 *
	 * @return string
	 */
	private function secondStepOf(?IUser $user): string {
		if ($user === null) {
			return 'unknown';
		}

		try {
			$states = $this->registry->getProviderStates($user);
		} catch (Throwable) {
			return 'unknown';
		}

		if ($this->anyStepOn(states: $states) === true) {
			return 'on';
		}

		return 'off';
	}//end secondStepOf()

	/**
	 * Whether any enabled provider is a second step of its own.
	 *
	 * @param array<string, bool> $states Provider id to enabled.
	 *
	 * @return bool
	 */
	private function anyStepOn(array $states): bool {
		foreach ($states as $provider => $enabled) {
			if ($enabled === true && in_array((string)$provider, self::NOT_A_STEP, true) === false) {
				return true;
			}
		}

		return false;
	}//end anyStepOn()

	/**
	 * Nextcloud's own security settings, where the user manages the second
	 * step and their sessions; null without a Nextcloud user.
	 *
	 * @param IUser|null $user The Nextcloud user, or null.
	 *
	 * @return string|null
	 */
	private function manageUrlFor(?IUser $user): ?string {
		if ($user === null) {
			return null;
		}

		return $this->urls->linkToRouteAbsolute('settings.PersonalSettings.index', ['section' => 'security']);
	}//end manageUrlFor()
}//end class
