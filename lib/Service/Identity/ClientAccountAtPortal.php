<?php

/**
 * Portaliq ClientAccountAtPortal
 *
 * A signed-in client account together with the portal it signed in to, the
 * pair every organisation-switch step reads (client-organisation-switch).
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
 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * An account and its portal, immutable.
 *
 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
 */
final class ClientAccountAtPortal {

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $portal  The portal signed in to.
	 * @param array<string, mixed> $account The signed-in account.
	 */
	public function __construct(
		public readonly array $portal,
		public readonly array $account,
	) {
	}//end __construct()
}//end class
