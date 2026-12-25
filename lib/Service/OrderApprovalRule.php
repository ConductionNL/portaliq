<?php

/**
 * Order Approval Rule
 *
 * Decides whether an order of a client administrator is placed at once or
 * waits for a second administrator, and who may give that approval. Amounts
 * are whole cents of the extra monthly sum; pure rules, no storage.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-order-above-the-limit-waits-for-a-second-administrator-req-cpo-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * The approval limit rule of REQ-CPO-004 and REQ-CPO-005.
 *
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-order-above-the-limit-waits-for-a-second-administrator-req-cpo-004
 */
class OrderApprovalRule {
	public const PLACE = 'place';

	public const WAIT = 'wait';

	/**
	 * Whether an order is placed alone or waits. A sum above the limit waits;
	 * a sum equal to the limit is placed. An organisation with no limit set
	 * (null) places every order alone, and a negative sum counts as zero.
	 *
	 * @param int      $extraMonthlyCents The extra monthly sum in cents.
	 * @param int|null $limitCents        The approval limit per month in cents, null when none is set.
	 *
	 * @return string PLACE or WAIT.
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-order-above-the-limit-waits-for-a-second-administrator-req-cpo-004
	 */
	public function decide(int $extraMonthlyCents, ?int $limitCents): string {
		if ($limitCents === null) {
			return self::PLACE;
		}

		if (max(0, $extraMonthlyCents) > max(0, $limitCents)) {
			return self::WAIT;
		}

		return self::PLACE;
	}//end decide()

	/**
	 * The administrators who may approve a waiting order: every administrator
	 * of the organisation except the person who ordered.
	 *
	 * @param list<array<string, mixed>> $team      The accounts of the organisation.
	 * @param string                     $orderedBy The subjectRef of the person who ordered.
	 *
	 * @return list<string> The subjectRefs that may approve.
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-order-above-the-limit-waits-for-a-second-administrator-req-cpo-004
	 */
	public function approvers(array $team, string $orderedBy): array {
		$out = [];
		foreach ($team as $account) {
			$ref = (string)($account['subjectRef'] ?? '');
			if ($ref === '' || $ref === $orderedBy) {
				continue;
			}

			if (($account['clientRole'] ?? '') === 'administrator') {
				$out[] = $ref;
			}
		}

		return $out;
	}//end approvers()

	/**
	 * Whether this person may approve a waiting order: an administrator who
	 * is not the one who ordered.
	 *
	 * @param list<array<string, mixed>> $team      The accounts of the organisation.
	 * @param string                     $orderedBy The subjectRef of the person who ordered.
	 * @param string                     $approver  The subjectRef of the would-be approver.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-approval-in-a-ticket-places-the-order-req-cpo-005
	 */
	public function mayApprove(array $team, string $orderedBy, string $approver): bool {
		return in_array($approver, $this->approvers(team: $team, orderedBy: $orderedBy), true);
	}//end mayApprove()
}//end class
