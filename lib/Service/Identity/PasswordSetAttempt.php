<?php

/**
 * Portaliq Password Set Attempt
 *
 * The three things a person sends from the portal's set-password page:
 * the account and the token from the mailed link, and the new password.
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

/**
 * A set-password request as it arrives from the portal page.
 *
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
final class PasswordSetAttempt {

	/**
	 * Constructor.
	 *
	 * @param string $userId   The account named in the link.
	 * @param string $token    The token in the link.
	 * @param string $password The new password.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	public function __construct(
		public readonly string $userId,
		public readonly string $token,
		public readonly string $password,
	) {
	}//end __construct()

	/**
	 * Whether every part was sent.
	 *
	 * @return bool False when the token or the password is empty.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	public function isComplete(): bool {
		return $this->token !== '' && $this->password !== '';
	}//end isComplete()
}//end class
