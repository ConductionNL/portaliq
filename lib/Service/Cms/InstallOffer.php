<?php

/**
 * Whether a portal offers to be installed as an app.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/install-offer-is-opt-in/specs/site-portal-parity/spec.md#requirement-the-install-offer-is-opt-in
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * The install offer is opt-in: only a portal whose `installOffer` is a literal true offers one.
 *
 * @spec openspec/changes/install-offer-is-opt-in/specs/site-portal-parity/spec.md#requirement-the-install-offer-is-opt-in
 */
class InstallOffer {

	/**
	 * Whether the portal opted in to the install offer; a request that resolves to no portal offers none.
	 *
	 * @param array<string, mixed>|null $portal The portal object, or null.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/install-offer-is-opt-in/specs/site-portal-parity/spec.md#requirement-the-install-offer-is-opt-in
	 */
	public static function isOn(?array $portal): bool {
		return (($portal['installOffer'] ?? false) === true);
	}//end isOn()

}//end class
