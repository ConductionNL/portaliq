<?php

/**
 * Portaliq NextcloudSecondStep
 *
 * The trust a `nextcloud` sign-in earns. A password alone is `low`. A portal
 * may declare `authentication.secondStepTrust: "substantial"`: a person who
 * also passed a second step on Nextcloud in this browser session then signs
 * in at `substantial` (client-organisation-users Q5; keepiq portal-handover,
 * "a password plus second-step sign-in must reach trust substantial").
 *
 * Nextcloud lets no page through before an enabled second step is passed, so
 * a user with an enabled provider who reaches this point has passed it. Two
 * exceptions are left out: backup codes are a fallback, not a provider of
 * their own, and a session opened with an app password skips the second step.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCP\Authentication\TwoFactorAuth\IRegistry;
use OCP\ISession;
use OCP\IUser;
use Throwable;

/**
 * Says which trust a Nextcloud sign-in earns on a portal.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */
class NextcloudSecondStep {

	/**
	 * The trust a password alone earns.
	 */
	public const LOW = 'low';

	/**
	 * The only trust a portal may grant for a passed second step.
	 */
	public const SUBSTANTIAL = 'substantial';

	/**
	 * Providers that are no second step of their own.
	 */
	private const NOT_A_STEP = ['backup_codes'];

	/**
	 * Constructor.
	 *
	 * @param IRegistry $registry Which second steps a user has enabled.
	 * @param ISession  $session  The Nextcloud browser session.
	 */
	public function __construct(
		private readonly IRegistry $registry,
		private readonly ISession $session,
	) {
	}//end __construct()

	/**
	 * The trust of this sign-in on this portal.
	 *
	 * @param array<string, mixed> $portal The portal signed in to.
	 * @param IUser|null           $user   The signed-in Nextcloud user.
	 *
	 * @return string `low` or `substantial`.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	public function trustFor(array $portal, ?IUser $user): string {
		if ($user !== null && $this->declaresSubstantial(portal: $portal) === true && $this->hasEnabledStep(user: $user) === true) {
			return self::SUBSTANTIAL;
		}

		return self::LOW;
	}//end trustFor()

	/**
	 * Whether the portal declares the substantial trust and this sign-in is not an app password.
	 *
	 * @param array<string, mixed> $portal The portal signed in to.
	 *
	 * @return bool True when the portal asks for substantial trust of an interactive sign-in.
	 */
	private function declaresSubstantial(array $portal): bool {
		$declared = ((array)($portal['authentication'] ?? []))['secondStepTrust'] ?? null;

		return $declared === self::SUBSTANTIAL && $this->session->get('app_password') === null;
	}//end declaresSubstantial()

	/**
	 * Whether the user has a real second step enabled; an unreadable registry counts as none.
	 *
	 * @param IUser $user The signed-in Nextcloud user.
	 *
	 * @return bool True when an enabled provider is a real step.
	 */
	private function hasEnabledStep(IUser $user): bool {
		try {
			$states = $this->registry->getProviderStates($user);
		} catch (Throwable) {
			return false;
		}

		foreach ($states as $provider => $enabled) {
			if ($enabled === true && in_array((string)$provider, self::NOT_A_STEP, true) === false) {
				return true;
			}
		}

		return false;
	}//end hasEnabledStep()
}//end class
