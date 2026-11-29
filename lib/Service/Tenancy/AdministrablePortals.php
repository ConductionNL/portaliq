<?php

/**
 * Portaliq Administrable Portals
 *
 * The rows of the Portals admin list for a user who is not an instance
 * administrator: only the portals that user may administer.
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
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t12
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Tenancy;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteStore;

/**
 * Lists the portals the signed-in user may administer.
 *
 * Only the Portals admin list narrows this way (decision of 28 Nov 2026,
 * option a): the portal schema's read rule stays as it is, so other staff
 * screens keep reading every portal. Each row is kept or dropped by
 * PortalAdminScope::mayAdminister, the same answer the per-portal admin
 * routes ask.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */
class AdministrablePortals {

	/**
	 * The fields a search term is matched against.
	 *
	 * @var array<int, string>
	 */
	private const SEARCH_FIELDS = ['title', 'slug', 'organisation'];

	/**
	 * Constructor.
	 *
	 * @param ExampleSiteStore $store Reads the portal rows.
	 * @param PortalAdminScope $scope Who may administer which portal.
	 */
	public function __construct(
		private readonly ExampleSiteStore $store,
		private readonly PortalAdminScope $scope,
	) {
	}//end __construct()

	/**
	 * The portals the signed-in user may administer, narrowed by status and
	 * a search term when given.
	 *
	 * @param string $status The status to keep (`published`, `draft`); empty keeps all.
	 * @param string $search A term matched against title, slug and organisation; empty keeps all.
	 *
	 * @return array<int, array<string, mixed>> The rows.
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t12
	 */
	public function forCurrentUser(string $status = '', string $search = ''): array {
		$filters = [];
		if ($status !== '') {
			$filters['status'] = $status;
		}

		$rows = [];
		foreach ($this->store->find(schema: 'portal', filters: $filters) as $portal) {
			if ($this->scope->mayAdminister(portal: $portal) === false) {
				continue;
			}

			if ($status !== '' && (string) ($portal['status'] ?? '') !== $status) {
				continue;
			}

			if (self::matches(portal: $portal, search: $search) === false) {
				continue;
			}

			$rows[] = $portal;
		}

		return $rows;
	}//end forCurrentUser()

	/**
	 * Whether a portal matches a search term (case-insensitive substring).
	 *
	 * @param array<string, mixed> $portal The portal row.
	 * @param string               $search The term; empty matches every row.
	 *
	 * @return bool True when it matches.
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t12
	 */
	public static function matches(array $portal, string $search): bool {
		$term = mb_strtolower(trim($search));
		if ($term === '') {
			return true;
		}

		foreach (self::SEARCH_FIELDS as $field) {
			$value = ($portal[$field] ?? null);
			if (is_string($value) === true && str_contains(mb_strtolower($value), $term) === true) {
				return true;
			}
		}

		return false;
	}//end matches()
}//end class
