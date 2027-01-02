<?php

/**
 * PortalFilteredRows: a declared filter value that is a list reads as one of its values.
 *
 * @category Tests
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

use OCA\Portaliq\Service\PortalFilteredRows;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * A list filter on a read by id.
 */
class PortalFilteredRowsListTest extends TestCase {
	use OuterRowsTrait;

	/**
	 * A sent or accepted quote matches `status: [sent, accepted]`; a draft does not.
	 *
	 * @return void
	 */
	public function testAListFilterMatchesOneOfItsValues(): void {
		$rows   = new PortalFilteredRows(logger: new NullLogger());
		$filter = ['status' => ['sent', 'accepted']];
		$this->assertTrue(condition: $rows->matchesFilter(row: ['status' => 'sent'], filter: $filter, scopeField: 'client'));
		$this->assertTrue(condition: $rows->matchesFilter(row: ['status' => 'accepted'], filter: $filter, scopeField: 'client'));
		$this->assertFalse(condition: $rows->matchesFilter(row: ['status' => 'draft'], filter: $filter, scopeField: 'client'));
		$this->assertFalse(condition: $rows->matchesFilter(row: [], filter: $filter, scopeField: 'client'));
	}//end testAListFilterMatchesOneOfItsValues()

	/**
	 * A scalar filter keeps matching exactly, as before.
	 *
	 * @return void
	 */
	public function testAScalarFilterStillMatchesExactly(): void {
		$rows = new PortalFilteredRows(logger: new NullLogger());
		$this->assertTrue(condition: $rows->matchesFilter(row: ['ticketType' => 'interaction'], filter: ['ticketType' => 'interaction'], scopeField: ''));
		$this->assertFalse(condition: $rows->matchesFilter(row: ['ticketType' => 'request'], filter: ['ticketType' => 'interaction'], scopeField: ''));
	}//end testAScalarFilterStillMatchesExactly()
	/**
	 * The scope field in a declared filter is left to the scope checks.
	 *
	 * @return void
	 */
	public function testTheScopeFieldInTheFilterIsIgnored(): void {
		$rows = new PortalFilteredRows(logger: new NullLogger());
		$this->assertTrue(condition: $rows->matchesFilter(row: ['client' => 'other', 'status' => 'sent'], filter: ['client' => 'mine', 'status' => 'sent'], scopeField: 'client'));
		$this->assertFalse(condition: $rows->matchesFilter(row: ['client' => 'other', 'status' => 'sent'], filter: ['client' => 'mine', 'status' => 'sent'], scopeField: 'status'));
	}//end testTheScopeFieldInTheFilterIsIgnored()

	/**
	 * A serialisable entity is deduplicated by the ids it serialises to; a
	 * row that is neither array nor entity has no ids and is kept as read.
	 *
	 * @return void
	 */
	public function testEntitiesAreDeduplicatedByTheirSerialisedIds(): void {
		$entity = new class implements \JsonSerializable {
			/**
			 * @return array<string, mixed>
			 */
			public function jsonSerialize(): array {
				return ['@self' => ['id' => 'a']];
			}//end jsonSerialize()
		};
		$objects = new class([[$entity, 'scalar'], [['id' => 'a'], ['uuid' => 'b']]]) {
			/**
			 * @param array<int, array<int, mixed>> $pages The pages in turn.
			 */
			public function __construct(private array $pages) {
			}//end __construct()

			/**
			 * @param array<string, mixed> $config The query.
			 *
			 * @return array<int, mixed>
			 */
			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				return (array)array_shift($this->pages);
			}//end findAll()
		};

		$rows = new PortalFilteredRows(logger: new NullLogger());
		$read = $this->outer($rows, $objects, 'lesson', 'student', ['s1' => true, 's2' => true], 'scopeField', 10, []);

		$this->assertSame([$entity, 'scalar', ['uuid' => 'b']], $read);
	}//end testEntitiesAreDeduplicatedByTheirSerialisedIds()
}//end class
