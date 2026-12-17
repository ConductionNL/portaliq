<?php

/**
 * Plan Order
 *
 * Works out the order summary of a change to the current subscription: the
 * monthly sum now and after, the extra sum, the part of it that falls on the
 * first invoice (prorated by days) and the ticket text that names the order.
 * Amounts are whole cents without VAT; pure rules, no storage.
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
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use DateTimeImmutable;

/**
 * The order summary of REQ-CPO-003.
 *
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
class PlanOrder {
	/**
	 * The summary of a change, or null when the sums or the start are not usable.
	 *
	 * @param array<string, mixed> $current The current subscription: monthlyCents.
	 * @param array<string, mixed> $change  The change: monthlyCents (after), start (Y-m-d), purchaseNumber, organisation.
	 *
	 * @return array<string, mixed>|null Before, after, extra, first-invoice part, start, purchase number, organisation.
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
	 */
	public function summary(array $current, array $change): ?array {
		$before = $current['monthlyCents'] ?? null;
		$after  = $change['monthlyCents'] ?? null;
		$start  = DateTimeImmutable::createFromFormat('!Y-m-d', (string)($change['start'] ?? ''));
		if (is_int($before) === false || is_int($after) === false || $start === false) {
			return null;
		}

		$extra = ($after - $before);
		return [
			'beforeCents'    => $before,
			'afterCents'     => $after,
			'extraCents'     => $extra,
			'firstInvoice'   => ['month' => $start->format('Y-m'), 'cents' => $this->prorated(extra: $extra, start: $start)],
			'start'          => $start->format('Y-m-d'),
			'purchaseNumber' => trim((string)($change['purchaseNumber'] ?? '')),
			'organisation'   => (string)($change['organisation'] ?? ''),
		];
	}//end summary()

	/**
	 * The extra sum for the days left in the start month, start day included.
	 *
	 * @param int               $extra The extra monthly sum in cents.
	 * @param DateTimeImmutable $start The day the change starts.
	 *
	 * @return int Whole cents, rounded.
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
	 */
	private function prorated(int $extra, DateTimeImmutable $start): int {
		$days = (int)$start->format('t');
		$left = ($days - (int)$start->format('j') + 1);
		return (int)round($extra * $left / $days);
	}//end prorated()

	/**
	 * The ticket for the operator: category order, a title and the summary as text.
	 *
	 * @param array<string, mixed> $summary The summary of summary().
	 *
	 * @return array<string, mixed> category, title, body.
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
	 */
	public function ticket(array $summary): array {
		$body = [
			'Organisation: '.$summary['organisation'],
			'Purchase number: '.$summary['purchaseNumber'],
			'Start: '.$summary['start'],
			'Monthly sum: '.$summary['beforeCents'].' -> '.$summary['afterCents'].' cents',
			'First invoice ('.$summary['firstInvoice']['month'].'): '.$summary['firstInvoice']['cents'].' cents',
		];

		return ['category' => 'order', 'title' => 'Order '.$summary['organisation'], 'body' => implode("\n", $body)];
	}//end ticket()
}//end class
