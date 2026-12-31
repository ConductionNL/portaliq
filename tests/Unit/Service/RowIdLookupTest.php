<?php

/**
 * RowIdLookup: the identifier of a row, in uuid-first or id-first order.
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
 *
 * @spec exclude Test of a shared row helper; the helper's @spec exclusion applies.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\RowIdLookup;
use PHPUnit\Framework\TestCase;

/**
 * The row id lookup.
 */
class RowIdLookupTest extends TestCase {
	/**
	 * When a row has both flat keys, the order decides which one wins.
	 *
	 * @return void
	 */
	public function testTheOrderDecidesBetweenTheFlatUuidAndId(): void {
		$row    = ['uuid' => 'u-1', 'id' => 'i-1'];
		$lookup = new RowIdLookup();

		$this->assertSame(expected: 'u-1', actual: $lookup->firstUuidOrId(row: $row));
		$this->assertSame(expected: 'i-1', actual: $lookup->firstIdOrUuid(row: $row));
	}//end testTheOrderDecidesBetweenTheFlatUuidAndId()

	/**
	 * The flat keys beat the `@self` block, which is tried in the same order.
	 *
	 * @return void
	 */
	public function testSelfIsTriedAfterTheFlatKeysInTheSameOrder(): void {
		$lookup = new RowIdLookup();
		$self   = ['@self' => ['uuid' => 'su', 'id' => 'si']];

		$this->assertSame(expected: 'su', actual: $lookup->firstUuidOrId(row: $self));
		$this->assertSame(expected: 'si', actual: $lookup->firstIdOrUuid(row: $self));
		$this->assertSame(expected: 'f', actual: $lookup->firstUuidOrId(row: $self + ['id' => 'f']));
	}//end testSelfIsTriedAfterTheFlatKeysInTheSameOrder()

	/**
	 * An integer id is returned as a string, and empty values are skipped.
	 *
	 * @return void
	 */
	public function testAnIntegerIdIsAStringAndEmptyValuesAreSkipped(): void {
		$lookup = new RowIdLookup();

		$this->assertSame(expected: '42', actual: $lookup->firstIdOrUuid(row: ['id' => 42]));
		$this->assertSame(expected: '0', actual: $lookup->firstIdOrUuid(row: ['id' => 0]));
		$this->assertSame(expected: 'u', actual: $lookup->firstIdOrUuid(row: ['id' => '', 'uuid' => 'u']));
	}//end testAnIntegerIdIsAStringAndEmptyValuesAreSkipped()

	/**
	 * Values that are not a string or an integer, and a `@self` that is not a block, name no id.
	 *
	 * @return void
	 */
	public function testOtherValuesNameNoId(): void {
		$lookup = new RowIdLookup();

		$this->assertNull(actual: $lookup->firstUuidOrId(row: ['uuid' => ['x'], 'id' => 1.5, '@self' => 'text']));
		$this->assertNull(actual: $lookup->firstIdOrUuid(row: []));
	}//end testOtherValuesNameNoId()
}//end class
