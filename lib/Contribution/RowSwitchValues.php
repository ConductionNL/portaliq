<?php

/**
 * Portaliq Row Switch Values (rows-switch)
 *
 * A `display: rows` block's `switchValues`: the two stored values of its
 * status field that a row draws as a switch instead of a pill and buttons.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-draw-a-two-state-status-as-a-switch
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a `display: rows` block's `switchValues`.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-draw-a-two-state-status-as-a-switch
 */
class RowSwitchValues {
	/**
	 * The longest stored value a switch may name.
	 */
	private const MAX_VALUE = 80;

	/**
	 * The block's `switchValues` when its display is `rows`, it has a status
	 * field, and `on` and `off` are two different, non-empty stored values;
	 * else nothing, and every row keeps its pill and its buttons.
	 *
	 * @param string               $display The block's display.
	 * @param array<string, mixed> $block   The declared block.
	 *
	 * @return array<string, array{on: string, off: string}>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-draw-a-two-state-status-as-a-switch
	 */
	public function keys(string $display, array $block): array {
		$values = ($block['switchValues'] ?? null);
		if ($display !== 'rows' || is_string($block['statusField'] ?? null) === false || is_array($values) === false) {
			return [];
		}

		$on  = $this->value(value: ($values['on'] ?? null));
		$off = $this->value(value: ($values['off'] ?? null));
		if ($on === null || $off === null || $on === $off) {
			return [];
		}

		return ['switchValues' => ['on' => $on, 'off' => $off]];
	}//end keys()

	/**
	 * A stored value a switch may name: a non-empty string of at most 80
	 * characters, else null.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string|null
	 */
	private function value(mixed $value): ?string {
		if (is_string($value) === false || $value === '' || mb_strlen($value) > self::MAX_VALUE) {
			return null;
		}

		return $value;
	}//end value()
}//end class
