<?php

/**
 * Portaliq Block Note Chip
 *
 * The chip of a side-column note: the app, collection and field of the
 * visitor's own row whose word the site draws beside the note's title.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-chip-from-the-visitors-own-row
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps a note's chip in shape. Built by PortalBlockNotes.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-chip-from-the-visitors-own-row
 */
final class BlockNoteChip {
	/**
	 * The note's `chip`: a short word beside its title, read from a field of
	 * the visitor's own first row in a collection of an app (board
	 * conduction/PtTickets: "SLA Plus" beside "Je afspraken", the client
	 * environment's `supportTier` from stackiq). Only names are kept, never a
	 * value: the site reads the row through the visitor's own contributions.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, array<string, string>> The chip, only when app, collection and field are names.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-chip-from-the-visitors-own-row
	 */
	public function project(array $note): array {
		$chip = ($note['chip'] ?? null);
		if (is_array($chip) === false) {
			return [];
		}

		$app        = ($chip['app'] ?? null);
		$collection = ($chip['collection'] ?? null);
		$field      = ($chip['field'] ?? null);
		$valid = $this->isName(value: $app, pattern: '/^[a-z][a-z0-9_]{0,63}$/') === true
			&& $this->isName(value: $collection, pattern: '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/') === true
			&& $this->isName(value: $field, pattern: '/^[A-Za-z][A-Za-z0-9_]{0,63}$/') === true;
		if ($valid === false) {
			return [];
		}

		return ['chip' => ['app' => $app, 'collection' => $collection, 'field' => $field]];
	}//end project()

	/**
	 * Whether a value is a string that matches the name pattern.
	 *
	 * @param mixed  $value   The value as stored.
	 * @param string $pattern The pattern a valid name matches.
	 *
	 * @return bool
	 */
	private function isName(mixed $value, string $pattern): bool {
		return is_string($value) === true && preg_match($pattern, $value) === 1;
	}//end isName()
}//end class
