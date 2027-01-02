<?php

/**
 * Reads outer rows through an OuterRowsQuery built from loose arguments.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\OuterRowsQuery;
use OCA\Portaliq\Service\PortalFilteredRows;

trait OuterRowsTrait {

	/**
	 * Read the outer rows of a via read.
	 *
	 * @param PortalFilteredRows   $rows       The reader under test.
	 * @param object               $objects    OpenRegister's ObjectService double.
	 * @param string               $schema     The target schema.
	 * @param string               $scopeField The collection's own scope field.
	 * @param array<string, true>  $targets    The verified target set.
	 * @param string               $match      'id' or 'scopeField'.
	 * @param int                  $limit      Maximum rows.
	 * @param array<string, mixed> $filter     The narrowing filter.
	 *
	 * @return array<int, mixed>|null
	 */
	private function outer(
		PortalFilteredRows $rows,
		object $objects,
		string $schema,
		string $scopeField,
		array $targets,
		string $match,
		int $limit,
		array $filter,
	): ?array {
		$query = new OuterRowsQuery(scopeField: $scopeField, targets: $targets, match: $match, limit: $limit, filter: $filter);
		$query->schema = $schema;

		return $rows->outerRows(objectService: $objects, query: $query);
	}//end outer()
}//end trait
