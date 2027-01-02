<?php

/**
 * Whether a declared field name can be used by a collection's keys.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * A field name is a plain identifier of at most 64 characters, and one of the collection's projected fields when it names any.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
class ProjectedFieldName {

	/**
	 * Whether a value is a usable field name.
	 *
	 * @param mixed                   $field     The declared field name.
	 * @param array<int, string>|null $projected The fields the collection projects; null for any.
	 *
	 * @return boolean True for a well-formed name the projection allows.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md
	 */
	public function isUsable(mixed $field, ?array $projected): bool {
		if (is_string($field) === false || preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $field) !== 1) {
			return false;
		}

		return $projected === null || in_array($field, $projected, true) === true;
	}//end isUsable()
}//end class
