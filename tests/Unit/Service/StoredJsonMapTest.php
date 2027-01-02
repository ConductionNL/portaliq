<?php

/**
 * Unit tests for StoredJsonMap: a stored setting read as a JSON map.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\StoredJsonMap;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A valid object or list is handed back; anything else gives an empty map.
 *
 * @spec openspec/changes/portal-acts-for-its-organisation/specs/portal-tenancy/spec.md#requirement-a-portal-read-or-write-runs-as-its-organisation-req-pao-001
 */
#[CoversClass(StoredJsonMap::class)]
class StoredJsonMapTest extends TestCase {

	/**
	 * An object and a list decode to arrays.
	 *
	 * @return void
	 */
	public function testAnObjectAndAListDecode(): void {
		$this->assertSame(expected: ['a' => ['b' => 1]], actual: StoredJsonMap::decode(json: '{"a":{"b":1}}'));
		$this->assertSame(expected: ['x', 'y'], actual: StoredJsonMap::decode(json: '["x","y"]'));
		$this->assertSame(expected: [], actual: StoredJsonMap::decode(json: '{}'));
	}//end testAnObjectAndAListDecode()

	/**
	 * Malformed text and a value that is not an object or list give nothing.
	 *
	 * @return void
	 */
	public function testMalformedOrScalarTextGivesNothing(): void {
		$this->assertSame(expected: [], actual: StoredJsonMap::decode(json: '{"a":'));
		$this->assertSame(expected: [], actual: StoredJsonMap::decode(json: ''));
		$this->assertSame(expected: [], actual: StoredJsonMap::decode(json: '"text"'));
		$this->assertSame(expected: [], actual: StoredJsonMap::decode(json: '42'));
		$this->assertSame(expected: [], actual: StoredJsonMap::decode(json: 'null'));
	}//end testMalformedOrScalarTextGivesNothing()
}//end class
