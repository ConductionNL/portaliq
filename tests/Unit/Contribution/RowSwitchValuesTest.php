<?php

/**
 * Portaliq Row Switch Values Test
 *
 * @category Test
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

use OCA\Portaliq\Contribution\RowSwitchValues;
use PHPUnit\Framework\TestCase;

/**
 * The on/off values of a rows block's switch: only on rows with a status
 * field, two different non-empty bounded strings.
 *
 * @covers \OCA\Portaliq\Contribution\RowSwitchValues
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-draw-a-two-state-status-as-a-switch
 */
class RowSwitchValuesTest extends TestCase {

	public function testTwoDifferentValuesOnARowsBlockWithAStatusFieldAreKept(): void {
		$block = ['statusField' => 'status', 'switchValues' => ['on' => 'active', 'off' => 'paused', 'junk' => 1]];

		$this->assertSame(['switchValues' => ['on' => 'active', 'off' => 'paused']], (new RowSwitchValues())->keys('rows', $block));
	}//end testTwoDifferentValuesOnARowsBlockWithAStatusFieldAreKept()

	public function testOtherDisplaysAndMissingPartsYieldNothing(): void {
		$keys = new RowSwitchValues();
		$on   = ['on' => 'a', 'off' => 'b'];

		$this->assertSame([], $keys->keys('cards', ['statusField' => 's', 'switchValues' => $on]));
		$this->assertSame([], $keys->keys('rows', ['switchValues' => $on]));
		$this->assertSame([], $keys->keys('rows', ['statusField' => 5, 'switchValues' => $on]));
		$this->assertSame([], $keys->keys('rows', ['statusField' => 's']));
		$this->assertSame([], $keys->keys('rows', ['statusField' => 's', 'switchValues' => 'x']));
	}//end testOtherDisplaysAndMissingPartsYieldNothing()

	public function testBothValuesMustBeDistinctNonEmptyBoundedStrings(): void {
		$keys = new RowSwitchValues();
		$with = static fn (array $values): array => ['statusField' => 's', 'switchValues' => $values];

		$this->assertSame([], $keys->keys('rows', $with(['on' => 'a'])));
		$this->assertSame([], $keys->keys('rows', $with(['off' => 'a'])));
		$this->assertSame([], $keys->keys('rows', $with(['on' => '', 'off' => 'a'])));
		$this->assertSame([], $keys->keys('rows', $with(['on' => 'a', 'off' => 1])));
		$this->assertSame([], $keys->keys('rows', $with(['on' => 'same', 'off' => 'same'])));
		$this->assertSame([], $keys->keys('rows', $with(['on' => str_repeat('x', 81), 'off' => 'a'])));
		$this->assertNotSame([], $keys->keys('rows', $with(['on' => str_repeat('x', 80), 'off' => 'a'])));
	}//end testBothValuesMustBeDistinctNonEmptyBoundedStrings()
}//end class
