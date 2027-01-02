<?php

/**
 * Portaliq Waiting Account Claim Outcome
 *
 * The answers of redeeming a waiting account's invitation secret.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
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
 * @spec exclude Structural contract, no functional requirement.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel\Contracts;

/**
 * The outcome codes a redeem answers with.
 *
 * @spec exclude Structural contract, no functional requirement.
 */
final class WaitingAccountClaimOutcome {
	/**
	 * The secret was right: the waiting account joined the caller's account.
	 */
	public const CLAIMED = 'claimed';

	/**
	 * The caller offered too many wrong secrets.
	 */
	public const LOCKED = 'locked';

	/**
	 * The caller's account cannot receive the invitation (about the caller, never the invitation).
	 */
	public const CANNOT_RECEIVE = 'cannot_receive';

	/**
	 * The waiting account's identity conflicts with a value the caller's account holds; nothing is spent.
	 */
	public const CONFLICT = 'conflict';

	/**
	 * Another request holds the lock past a short wait; nothing changed, trying again is safe.
	 */
	public const BUSY = 'busy';
}//end class
