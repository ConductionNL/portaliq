<?php

/**
 * Portaliq Action Key Rules
 *
 * The two small key rules an action's configuration is passed through: the
 * sensitive-action keys and the choice submit label. Grouped so the action
 * normaliser names one collaborator for them (phpmd coupling).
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
 * Applies the key rules of an action.
 *
 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t1
 */
class ActionKeyRules {

	/**
	 * The action with its sensitive-action keys normalised.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t1
	 */
	public function sensitive(array $action): array {
		return (new SensitiveActionKeys())->apply(action: $action);
	}//end sensitive()

	/**
	 * The action with its `choiceSubmitLabel` kept only as a text with a `{choice}` place.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t1
	 */
	public function choiceSubmitLabel(array $action): array {
		return (new ChoiceSubmitLabelKey())->apply(action: $action);
	}//end choiceSubmitLabel()
}//end class
