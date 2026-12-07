<?php

/**
 * Portaliq Portal Grant Rules
 *
 * Reads the per-portal grant rules portaliq writes into a schema's
 * authorization: `{group, match: {<field>: <portal>}}`, nothing else.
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
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Tenancy;

/**
 * Tells the per-portal grant rules from any other authorization rule.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */
final class PortalGrantRules {
	/**
	 * The rules among these that portaliq wrote for a portal, any portal.
	 *
	 * @param mixed  $rules One action's rules.
	 * @param string $field The row field naming the portal.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	public function grantsIn(mixed $rules, string $field = 'portal'): array {
		if (is_array($rules) === false) {
			return [];
		}

		return array_values(array_filter($rules, fn (mixed $rule): bool => $this->portalOf(rule: $rule, field: $field) !== null));
	}//end grantsIn()

	/**
	 * The portal a per-portal grant rule is for, or null for any other rule.
	 *
	 * @param mixed  $rule  One rule.
	 * @param string $field The row field naming the portal.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
	 */
	public function portalOf(mixed $rule, string $field): ?string {
		if (is_array($rule) === false || array_keys($rule) !== ['group', 'match'] || is_array($rule['match']) === false) {
			return null;
		}

		if (array_keys($rule['match']) !== [$field] || is_string($rule['match'][$field]) === false) {
			return null;
		}

		return $rule['match'][$field];
	}//end portalOf()
}//end class
