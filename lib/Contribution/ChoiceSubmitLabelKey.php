<?php

/**
 * Portaliq Choice Submit Label Key
 *
 * Keeps an action's `choiceSubmitLabel` only as a text with its `{choice}` place.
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
 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * `choiceSubmitLabel`: the button's words once a time is chosen, with a
 * `{choice}` place the form fills ("{choice} vastleggen").
 *
 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t1
 */
class ChoiceSubmitLabelKey {
	/**
	 * The action without a `choiceSubmitLabel` that is no text with its place.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t1
	 */
	public function apply(array $action): array {
		if (array_key_exists('choiceSubmitLabel', $action) === false) {
			return $action;
		}

		$label = $action['choiceSubmitLabel'];
		if (is_string($label) === false || str_contains($label, '{choice}') === false) {
			unset($action['choiceSubmitLabel']);
		}

		return $action;
	}//end apply()
}//end class
