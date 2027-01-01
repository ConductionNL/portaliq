<?php

/**
 * RowIdentifier: the id a row is known by.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\RowIdentifier;
use PHPUnit\Framework\TestCase;

/**
 * The row identifier.
 */
class RowIdentifierTest extends TestCase {
	/**
	 * The row's own id wins, then its uuid, then the uuid and id of its @self block.
	 *
	 * @return void
	 */
	public function testIdsAreTriedInOrder(): void {
		$identifier = new RowIdentifier();
		$all = ['id' => 'a', 'uuid' => 'b', '@self' => ['uuid' => 'c', 'id' => 'd']];
		$this->assertSame(expected: 'a', actual: $identifier->idFor(row: $all, fallback: 'f'));
		$this->assertSame(expected: 'b', actual: $identifier->idFor(row: ['uuid' => 'b', '@self' => ['uuid' => 'c']], fallback: 'f'));
		$this->assertSame(expected: 'c', actual: $identifier->idFor(row: ['@self' => ['uuid' => 'c', 'id' => 'd']], fallback: 'f'));
		$this->assertSame(expected: 'd', actual: $identifier->idFor(row: ['@self' => ['id' => 'd']], fallback: 'f'));
	}//end testIdsAreTriedInOrder()

	/**
	 * An integer id is read as text; empty, null and non-scalar ids are skipped.
	 *
	 * @return void
	 */
	public function testEmptyAndOddIdsAreSkipped(): void {
		$identifier = new RowIdentifier();
		$this->assertSame(expected: '42', actual: $identifier->idFor(row: ['id' => 42], fallback: 'f'));
		$this->assertSame(expected: 'u', actual: $identifier->idFor(row: ['id' => '', 'uuid' => 'u'], fallback: 'f'));
		$this->assertSame(expected: 'u', actual: $identifier->idFor(row: ['id' => ['x'], 'uuid' => 'u'], fallback: 'f'));
		$this->assertSame(expected: 'u', actual: $identifier->idFor(row: ['id' => 1.5, 'uuid' => 'u'], fallback: 'f'));
	}//end testEmptyAndOddIdsAreSkipped()

	/**
	 * A row without any id gets the fallback, also when @self is not a list.
	 *
	 * @return void
	 */
	public function testFallbackWhenNoIdExists(): void {
		$identifier = new RowIdentifier();
		$this->assertSame(expected: 'f', actual: $identifier->idFor(row: [], fallback: 'f'));
		$this->assertSame(expected: 'f', actual: $identifier->idFor(row: ['@self' => 'text'], fallback: 'f'));
	}//end testFallbackWhenNoIdExists()
}//end class
