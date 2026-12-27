<?php

/**
 * Portaliq Block Note Preset
 *
 * The fields a note's button fills in when it opens a call to action of the
 * page ("Meld een storing" opens "Nieuw ticket" as an outage).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps a note's preset in shape. Built by PortalBlockNotes.
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */
final class BlockNotePreset {
	/**
	 * The most fields a preset fills in.
	 */
	private const MAX_FIELDS = 5;

	/**
	 * The longest value a preset field holds.
	 */
	private const MAX_LENGTH = 200;

	/**
	 * The note's `preset`: field names with the text each is filled in with
	 * when the note's button opens its call to action (board
	 * conduction/PtTickets: "Meld een storing" opens "Nieuw ticket" with
	 * `requestType: storing`). Kept only for a note that names an action; a
	 * field that is not a name or a value that is not a short text is left
	 * out, and at most five fields are kept. The form itself fills in only
	 * the fields its action asks.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, array<string, string>> The preset, only when it keeps a field.
	 *
	 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
	 */
	public function project(array $note): array {
		$preset = ($note['preset'] ?? null);
		if (is_array($preset) === false || $this->opensAction(note: $note) === false) {
			return [];
		}

		$kept = $this->kept(preset: $preset);
		if ($kept === []) {
			return [];
		}

		return ['preset' => $kept];
	}//end project()

	/**
	 * Whether the note names an action its button opens.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return bool
	 */
	private function opensAction(array $note): bool {
		$action = ($note['action'] ?? null);

		return is_string($action) === true && preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $action) === 1;
	}//end opensAction()

	/**
	 * The well-formed fields of a preset, at most five, in their order.
	 *
	 * @param array<mixed, mixed> $preset The preset as stored.
	 *
	 * @return array<string, string> The fields kept.
	 */
	private function kept(array $preset): array {
		$kept = [];
		foreach ($preset as $field => $value) {
			$text = $this->value(field: $field, value: $value);
			if ($text !== null) {
				$kept[$field] = $text;
			}
		}

		return array_slice($kept, 0, self::MAX_FIELDS, true);
	}//end kept()

	/**
	 * One preset field's text, or null when the field is not a plain name or
	 * its value not a short text.
	 *
	 * @param int|string $field The field name.
	 * @param mixed      $value The value as stored.
	 *
	 * @return string|null The text, without markup, or null.
	 */
	private function value(int|string $field, mixed $value): ?string {
		if (is_string($field) === false || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $field) !== 1) {
			return null;
		}

		$text = $this->textOf(value: $value);
		if ($text === '' || mb_strlen($text) > self::MAX_LENGTH) {
			return null;
		}

		return $text;
	}//end value()

	/**
	 * A value as plain text: a string without markup and surrounding space, else ''.
	 *
	 * @param mixed $value The value as stored.
	 *
	 * @return string The text, or ''.
	 */
	private function textOf(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return trim(strip_tags($value));
	}//end textOf()
}//end class
