<?php

/**
 * Portaliq Portal Block Layout Copy Flags
 *
 * The flags of a detail block entry that draws a second copy of the block it
 * matches (board conduction/PtTicket 'Hoort bij'): `again` draws the copy,
 * `quietWhenNoFacts` leaves a card with no fact out. Each is kept only as true.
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
 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps a detail block's copy flags, each only as true.
 *
 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
 */
final class PortalBlockLayoutCopyFlags {

	/**
	 * The flags a detail block entry may carry.
	 */
	private const FLAGS = ['again', 'quietWhenNoFacts'];

	/**
	 * The kept flags of an entry.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, bool> The flags that are true.
	 *
	 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
	 */
	public function forEntry(array $entry): array {
		$out = [];
		foreach (self::FLAGS as $flag) {
			if (($entry[$flag] ?? null) === true) {
				$out[$flag] = true;
			}
		}

		return $out;
	}//end forEntry()
}//end class
