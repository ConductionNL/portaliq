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
	 * `requestType: storing`). Kept only for a note whose button opens an
	 * action; a field that is not a name or a value that is not a short text
	 * is left out, and at most five fields are kept. The form itself fills in
	 * only the fields its action asks.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 * @param array<string, mixed> $one  The note so far; it has `action` when its button opens one.
	 *
	 * @return array<string, array<string, string>> The preset, only when it keeps a field.
	 *
	 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
	 */
	public function project(array $note, array $one): array {
		$preset = ($note['preset'] ?? null);
		if (isset($one['action']) === false || is_array($preset) === false) {
			return [];
		}

		$kept = [];
		foreach ($preset as $field => $value) {
			if (count($kept) === self::MAX_FIELDS) {
				break;
			}

			$text = $this->value(field: $field, value: $value);
			if ($text !== null) {
				$kept[$field] = $text;
			}
		}

		if ($kept === []) {
			return [];
		}

		return ['preset' => $kept];
	}//end project()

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
		if (is_string($field) === false || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $field) !== 1
			|| is_string($value) === false
		) {
			return null;
		}

		$text = trim(strip_tags($value));
		if ($text === '' || mb_strlen($text) > self::MAX_LENGTH) {
			return null;
		}

		return $text;
	}//end value()
}//end class
