<?php

/**
 * Portaliq Waiting Claim Context
 *
 * What a claim of a waiting account knows once the secret has opened it: the
 * caller's account, the waiting account, the session, the moment and the
 * account finder. One value instead of five parameters on every step.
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
 * @spec openspec/specs/portal-identity-space/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use DateTimeImmutable;

/**
 * The facts of one claim of a waiting account.
 *
 * @spec openspec/specs/portal-identity-space/spec.md
 */
final class WaitingClaimContext {
	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $account The caller's account.
	 * @param array<string, mixed> $waiting The waiting account the secret opened.
	 * @param array<string, mixed> $subject The session.
	 * @param DateTimeImmutable    $moment  The moment.
	 * @param PortalAccountLookup  $lookup  The account finder.
	 */
	public function __construct(
		public readonly array $account,
		public readonly array $waiting,
		public readonly array $subject,
		public readonly DateTimeImmutable $moment,
		public readonly PortalAccountLookup $lookup,
	) {
	}//end __construct()
}//end class
