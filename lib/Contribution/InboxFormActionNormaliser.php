<?php

/**
 * Portaliq Inbox Form Action Normaliser
 *
 * Keeps the `formAction` an inbox collection declares only when it names a
 * create action of the same contribution.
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
 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * `formAction: <action id>` on a `kind: inbox` collection: the message asks
 * the resident something the app's own form answers (board vaartveld/Berichten:
 * "Kies een tijd" with the times inside the message). The action must be a
 * `type: create` action of the same contribution, so the form sends through
 * the same scoped create as anywhere else; anything else is dropped.
 *
 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t1
 */
class InboxFormActionNormaliser {

	/**
	 * Keep each inbox collection's `formAction` when it names a create action.
	 *
	 * @param array<int, array<string, mixed>> $collections The sanitised collections.
	 * @param array<int, array<string, mixed>> $actions     The sanitised actions.
	 *
	 * @return array<int, array<string, mixed>> The collections.
	 *
	 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t1
	 */
	public function resolve(array $collections, array $actions): array {
		$creates = $this->createActions(actions: $actions);
		foreach ($collections as $index => $collection) {
			if (is_array($collection) === false) {
				continue;
			}

			$declared = ($collection['formAction'] ?? null);
			$subset   = ($collection['formFields'] ?? null);
			unset($collections[$index]['formAction'], $collections[$index]['formFields']);
			$isInbox = (($collection['kind'] ?? '') === 'inbox');
			if ($isInbox === false || is_string($declared) === false || isset($creates[$declared]) === false) {
				continue;
			}

			$collections[$index]['formAction'] = $declared;
			$fields = $this->formFields(declared: $subset, whitelist: $creates[$declared]);
			if ($fields !== []) {
				$collections[$index]['formFields'] = $fields;
			}
		}

		return $collections;
	}//end resolve()

	/**
	 * The fields of the action the message draws (`formFields`): the named
	 * ones the action whitelists, in the declared order; none keeps them all.
	 *
	 * @param mixed              $declared  The declared `formFields`.
	 * @param array<int, string> $whitelist The action's `fields`.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t2
	 */
	private function formFields(mixed $declared, array $whitelist): array {
		if (is_array($declared) === false) {
			return [];
		}

		$kept = array_filter($declared, static fn ($field): bool => is_string($field) === true && in_array($field, $whitelist, true) === true);
		return array_values(array_unique($kept));
	}//end formFields()

	/**
	 * The contribution's create actions: their fields by action id.
	 *
	 * @param array<int, array<string, mixed>> $actions The sanitised actions.
	 *
	 * @return array<string, array<int, string>>
	 */
	private function createActions(array $actions): array {
		$creates = [];
		foreach ($actions as $action) {
			if (is_array($action) === true && ($action['type'] ?? '') === 'create' && is_string($action['id'] ?? null) === true) {
				$creates[$action['id']] = array_values(array_filter((array)($action['fields'] ?? []), 'is_string'));
			}
		}

		return $creates;
	}//end createActions()
}//end class
