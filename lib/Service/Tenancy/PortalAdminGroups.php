<?php

/**
 * Portaliq Portal Admin Groups
 *
 * The group ids a portal names in `adminGroups`, cleaned: trimmed,
 * non-empty strings, once each.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Tenancy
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
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Tenancy;

/**
 * Reads a portal's admin groups.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
 */
final class PortalAdminGroups {
	/**
	 * The group ids a portal names in `adminGroups`: non-empty strings only.
	 *
	 * @param array<string, mixed> $portal The portal row.
	 *
	 * @return array<int, string> The group ids.
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	public function adminGroupsOf(array $portal): array {
		$groups = ($portal['adminGroups'] ?? null);
		if (is_array($groups) === false) {
			return [];
		}

		$out = [];
		foreach ($groups as $gid) {
			if (is_string($gid) === true && trim($gid) !== '') {
				$out[] = trim($gid);
			}
		}

		return array_values(array_unique($out));
	}//end adminGroupsOf()
}//end class
