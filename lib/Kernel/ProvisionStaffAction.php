<?php

/**
 * The staff action that provisions portal accounts
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec exclude Structural constants, no functional requirement.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel;

/**
 * The staff action that provisions portal accounts.
 *
 * @spec exclude Structural constants, no functional requirement.
 */
final class ProvisionStaffAction {

	/**
	 * The ADR-023 action both methods are gated by.
	 */
	public const PROVISION = 'portal.provision';
}//end class
