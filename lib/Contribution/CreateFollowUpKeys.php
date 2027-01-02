<?php

/**
 * Portaliq Create Follow-up Keys (create-action-follow-up)
 *
 * A create action may name the row action that runs on the record it has
 * just written: `followUp: {action, collection, skipLabel, note?}`. The form
 * then offers two buttons: its submit button creates the record and runs the
 * row action `action` on it, through the collection `collection` (the same
 * forward a row's own button uses), and a second button labelled `skipLabel`
 * creates the record only. `note` is one sentence under the buttons that says
 * what the difference is.
 *
 * INVARIANT: presentation-only. The follow-up is the ordinary row-action
 * forward; the server proves the new record through the collection's scope
 * and checks the action's `rowWhen` on it, as it does for any row. A
 * malformed declaration is dropped whole and the action keeps its single
 * submit button.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-run-a-row-action-on-the-record-it-wrote
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a well-formed `followUp` on a create action, drops it elsewhere.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-run-a-row-action-on-the-record-it-wrote
 */
class CreateFollowUpKeys {
	/**
	 * The manifest key.
	 */
	public const KEY = 'followUp';

	/**
	 * An action or collection id: a plain identifier.
	 */
	private const IDENTIFIER = '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/';

	/**
	 * The longest label or note kept.
	 */
	private const MAX_TEXT = 300;

	/**
	 * The action with its follow-up sanitised, or without one.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-run-a-row-action-on-the-record-it-wrote
	 */
	public function normalise(array $action): array {
		if (array_key_exists(self::KEY, $action) === false) {
			return $action;
		}

		$followUp = $this->followUp(action: $action);
		unset($action[self::KEY]);
		if ($followUp !== null) {
			$action[self::KEY] = $followUp;
		}

		return $action;
	}//end normalise()

	/**
	 * The clean follow-up, or null when it cannot be honoured.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array{action: string, collection: string, skipLabel: string, note?: string}|null
	 */
	private function followUp(array $action): ?array {
		$declared = $action[self::KEY];
		if (($action['type'] ?? null) !== 'create' || is_array($declared) === false) {
			return null;
		}

		$clean = $this->required(action: $action, declared: $declared);
		if ($clean === null) {
			return null;
		}

		$note = $this->text(value: ($declared['note'] ?? null));
		if ($note !== null) {
			$clean['note'] = $note;
		}

		return $clean;
	}//end followUp()

	/**
	 * The follow-up without its note, or null when a part is missing or it points at its own action.
	 *
	 * @param array<string, mixed> $action   The action.
	 * @param array<string, mixed> $declared The declared follow-up.
	 *
	 * @return array{action: string, collection: string, skipLabel: string}|null
	 */
	private function required(array $action, array $declared): ?array {
		$target     = $this->identifier(value: ($declared['action'] ?? null));
		$collection = $this->identifier(value: ($declared['collection'] ?? null));
		$skipLabel  = $this->text(value: ($declared['skipLabel'] ?? null));
		if ($target === null || $collection === null || $skipLabel === null || $target === ($action['id'] ?? null)) {
			return null;
		}

		return ['action' => $target, 'collection' => $collection, 'skipLabel' => $skipLabel];
	}//end required()

	/**
	 * A plain identifier, or null.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string|null
	 */
	private function identifier(mixed $value): ?string {
		if (is_string($value) === false || preg_match(self::IDENTIFIER, $value) !== 1) {
			return null;
		}

		return $value;
	}//end identifier()

	/**
	 * A non-empty trimmed text of reasonable length, or null.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string|null
	 */
	private function text(mixed $value): ?string {
		if (is_string($value) === false) {
			return null;
		}

		$value = trim($value);
		if ($value === '' || mb_strlen($value) > self::MAX_TEXT) {
			return null;
		}

		return $value;
	}//end text()
}//end class
