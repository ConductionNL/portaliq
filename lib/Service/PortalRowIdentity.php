<?php

/**
 * Portaliq Portal Row Identity
 *
 * The identifier candidates of a normalised row and the per-row tenant check,
 * as the portal writer uses them to confirm a row it re-read is the one asked
 * for and belongs to the subject's organisation.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Row identifiers and the tenant check for the portal writer.
 */
trait PortalRowIdentity {
	/**
	 * Collect a row's identifier candidates (`id` / `uuid`, flat or in the
	 * `@self` envelope) for the ownership id match.
	 *
	 * @param array<string, mixed> $row The normalised row.
	 *
	 * @return array<int, string>
	 */
	private function rowIds(array $row): array {
		$self = ($row['@self'] ?? null);
		$candidates = [
			($row['id'] ?? null),
			($row['uuid'] ?? null),
		];
		if (is_array($self) === true) {
			$candidates[] = ($self['id'] ?? null);
			$candidates[] = ($self['uuid'] ?? null);
		}

		$ids = [];
		foreach ($candidates as $candidate) {
			if ((is_string($candidate) === true || is_int($candidate) === true) && (string)$candidate !== '') {
				$ids[] = (string)$candidate;
			}
		}

		return $ids;
	}//end rowIds()

	/**
	 * The per-row tenant check shared with the reader: enforced only when both
	 * the subject and the row carry an organisation.
	 *
	 * @param array<string, mixed> $row The normalised row.
	 * @param string $organisation The expected tenant (empty = skip).
	 *
	 * @return bool
	 */
	private function organisationMatches(array $row, string $organisation): bool {
		$rowOrganisation = (string)($row['organisation'] ?? '');
		return $organisation === '' || $rowOrganisation === '' || $rowOrganisation === $organisation;
	}//end organisationMatches()
}//end trait
