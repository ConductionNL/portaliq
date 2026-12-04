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
		$creates = $this->createActionIds(actions: $actions);
		foreach ($collections as $index => $collection) {
			if (is_array($collection) === false || array_key_exists('formAction', $collection) === false) {
				continue;
			}

			$declared = $collection['formAction'];
			unset($collections[$index]['formAction']);
			$isInbox = (($collection['kind'] ?? '') === 'inbox');
			if ($isInbox === true && is_string($declared) === true && in_array($declared, $creates, true) === true) {
				$collections[$index]['formAction'] = $declared;
			}
		}

		return $collections;
	}//end resolve()

	/**
	 * The ids of the contribution's create actions.
	 *
	 * @param array<int, array<string, mixed>> $actions The sanitised actions.
	 *
	 * @return array<int, string>
	 */
	private function createActionIds(array $actions): array {
		$ids = [];
		foreach ($actions as $action) {
			if (is_array($action) === true && ($action['type'] ?? '') === 'create' && is_string($action['id'] ?? null) === true) {
				$ids[] = $action['id'];
			}
		}

		return $ids;
	}//end createActionIds()
}//end class
