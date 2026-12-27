<?php

/**
 * Portaliq Portal Domain Entries (portal-cms-admin-ui)
 *
 * Reads a portal's domain entries: which ones name a host, and which ones a
 * re-check applies to. It holds no state and touches no storage.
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
 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-3
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Reads a portal's domain entries without touching storage.
 *
 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-3
 */
final class PortalDomainEntries {
	/**
	 * The portal's domain entries that name a host.
	 *
	 * @param array<string, mixed> $portal The portal row.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-3
	 */
	public function named(array $portal): array {
		$out = [];
		foreach ((array)($portal['domains'] ?? []) as $domain) {
			$host = null;
			if (is_array($domain) === true) {
				$host = ($domain['hostname'] ?? null);
			}

			if (is_string($host) === true && preg_match('/^[A-Za-z0-9]([A-Za-z0-9.-]{0,251}[A-Za-z0-9])?$/', $host) === 1) {
				$out[] = $domain;
			}
		}

		return $out;
	}//end named()

	/**
	 * Whether a domain entry is verified and still carries its verification token.
	 *
	 * @param array<string, mixed> $domain The domain entry.
	 *
	 * @return bool True when a re-check applies.
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-3
	 */
	public function isRecheckable(array $domain): bool {
		return ($domain['verified'] ?? false) === true && trim((string)($domain['verificationToken'] ?? '')) !== '';
	}//end isRecheckable()
}//end class
