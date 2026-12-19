<?php

/**
 * Plan Quote
 *
 * Works out the lines and the sum of a package choice from the package
 * catalogue, per month or, where the price list has a yearly price, per year
 * (Q5, decided 17 Dec 2026: a price per term, the discount is data). Amounts are whole cents without VAT; pure rules, no
 * storage. An unknown package or option gives no quote, never a guessed price.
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
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * The calculator sum of REQ-CPO-001.
 *
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */
class PlanQuote {
	/**
	 * The quote of a choice, or null when the catalogue cannot price it.
	 *
	 * @param array<string, mixed> $catalogue The catalogue, keyed by id: plans (perUserCents, perUserYearlyCents),
	 *                                        options (monthlyCents, yearlyCents).
	 * @param array<string, mixed> $choice    The choice: plan, users, options (list of ids) and term (month, the default, or year).
	 *
	 * @return array<string, mixed>|null Lines, term, totalCents, monthlyCents or yearlyCents, and perUserCents, or null.
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
	 */
	public function quote(array $catalogue, array $choice): ?array {
		$users   = (int)($choice['users'] ?? 0);
		$yearly  = (($choice['term'] ?? 'month') === 'year');
		$planKey = 'perUserCents';
		if ($yearly === true) {
			$planKey = 'perUserYearlyCents';
		}

		$plan = $catalogue['plans'][(string)($choice['plan'] ?? '')][$planKey] ?? null;
		if ($users < 1 || is_int($plan) === false) {
			return null;
		}

		$lines = [['id' => (string)$choice['plan'], 'cents' => $plan * $users]];
		$extra = $this->optionLines(catalogue: $catalogue, choice: $choice, yearly: $yearly);
		if ($extra === null) {
			return null;
		}

		return $this->total(lines: array_merge($lines, $extra), users: $users, yearly: $yearly);
	}//end quote()

	/**
	 * The lines of the chosen options, or null when one has no price.
	 *
	 * @param array<string, mixed> $catalogue The package catalogue.
	 * @param array<string, mixed> $choice    The choice.
	 * @param bool                 $yearly    Whether the yearly prices are read.
	 *
	 * @return list<array<string, mixed>>|null
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
	 */
	private function optionLines(array $catalogue, array $choice, bool $yearly): ?array {
		$key = 'monthlyCents';
		if ($yearly === true) {
			$key = 'yearlyCents';
		}

		$lines = [];
		foreach ((array)($choice['options'] ?? []) as $id) {
			$cents = $catalogue['options'][(string)$id][$key] ?? null;
			if (is_int($cents) === false) {
				return null;
			}

			$lines[] = ['id' => (string)$id, 'cents' => $cents];
		}

		return $lines;
	}//end optionLines()

	/**
	 * The sum of the lines and the price per user, rounded to whole cents.
	 *
	 * @param list<array<string, mixed>> $lines  The priced lines.
	 * @param int                        $users  The number of users, at least one.
	 * @param bool                       $yearly Whether the sum is per year.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
	 */
	private function total(array $lines, int $users, bool $yearly): array {
		$sum    = (int)array_sum(array_column($lines, 'cents'));
		$term   = 'month';
		$sumKey = 'monthlyCents';
		if ($yearly === true) {
			$term   = 'year';
			$sumKey = 'yearlyCents';
		}

		return [
			'lines'        => $lines,
			'term'         => $term,
			'totalCents'   => $sum,
			$sumKey        => $sum,
			'perUserCents' => (int)round($sum / $users),
		];
	}//end total()
}//end class
