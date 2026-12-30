<?php

/**
 * Portaliq Block Note Log Filter
 *
 * Which log a note shows (`log: {action, rowField}`, board
 * commonground/PtCredentials: the merged log of the handovers).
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
 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps a note's `log` in shape. Built by PortalBlockNotes.
 *
 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
 */
class BlockNoteLogFilter {

	/**
	 * A name of an action or of a row field.
	 */
	private const NAME = '/^[A-Za-z][A-Za-z0-9_]{0,63}$/';

	/**
	 * The note's `log`, only when it names an action and a row field.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> `['log' => ['action' => ..., 'rowField' => ...]]`, or nothing.
	 *
	 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
	 */
	public function project(array $note): array {
		$given = ($note['log'] ?? null);
		if (is_array($given) === false) {
			return [];
		}

		if ($this->isName(name: ($given['action'] ?? null)) === false || $this->isName(name: ($given['rowField'] ?? null)) === false) {
			return [];
		}

		return ['log' => ['action' => $given['action'], 'rowField' => $given['rowField']]];
	}//end project()

	/**
	 * Whether a value is a name an action or a row field may carry.
	 *
	 * @param mixed $name The value.
	 *
	 * @return bool True for a name.
	 */
	private function isName(mixed $name): bool {
		return is_string($name) === true && preg_match(self::NAME, $name) === 1;
	}//end isName()
}//end class
