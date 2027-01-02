<?php

/**
 * Portaliq Portal Mode Offer
 *
 * Whether a portal offers a sign-in mode, for the components that only ask
 * that one question (portal-scoping-and-auth Task 4).
 *
 * @category Auth
 * @package  OCA\Portaliq\Auth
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
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
 */

declare(strict_types=1);

namespace OCA\Portaliq\Auth;

/**
 * Answers whether a portal offers one sign-in mode.
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
 */
final class PortalModeOffer {

	/**
	 * Whether the portal's `authentication` block offers a mode; a portal with no or a malformed block offers none.
	 *
	 * @param array<string, mixed>|null $portal The portal record, or null for none.
	 * @param string                    $mode   One of PortalAuthConfig::MODES.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public static function offers(?array $portal, string $mode): bool {
		return PortalAuthConfig::fromPortal(portal: $portal)->offers(mode: $mode);
	}//end offers()
}//end class
