<?php

/**
 * Tests for BoundedListKey.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\BoundedListKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BoundedListKey::class)]
class BoundedListKeyTest extends TestCase {

	/**
	 * Cleans each entry against the projected fields, drops the empty ones and reads only the first `max`.
	 *
	 * @return void
	 */
	public function testEntriesAreCleanedDroppedAndBounded(): void {
		$seen  = [];
		$entry = static function (mixed $item, mixed $projected) use (&$seen): array {
			$seen[] = $projected;
			if ($item === 'x') {
				return [];
			}

			return ['v' => $item];
		};

		$kept = (new BoundedListKey())->keep(
			collection: ['fields' => ['a'], 'list' => ['one', 'x', 'two', 'three']],
			key: 'list',
			max: 3,
			entry: $entry
		);

		$this->assertSame(expected: ['fields' => ['a'], 'list' => [['v' => 'one'], ['v' => 'two']]], actual: $kept);
		$this->assertSame(expected: [['a'], ['a'], ['a']], actual: $seen);
	}//end testEntriesAreCleanedDroppedAndBounded()

	/**
	 * The key goes when it is not a list or nothing survives; a collection without it is returned as it was.
	 *
	 * @return void
	 */
	public function testTheKeyGoesWhenNothingSurvives(): void {
		$none = static fn (mixed $item, mixed $projected): array => [];
		$some = static fn (mixed $item, mixed $projected): array => ['v' => $item];
		$keep = new BoundedListKey();
		$bare = ['id' => 1];

		$this->assertSame(expected: $bare, actual: $keep->keep(collection: ['id' => 1, 'list' => ['a']], key: 'list', max: 4, entry: $none));
		$this->assertSame(expected: $bare, actual: $keep->keep(collection: ['id' => 1, 'list' => ['k' => 'a']], key: 'list', max: 4, entry: $some));
		$this->assertSame(expected: $bare, actual: $keep->keep(collection: ['id' => 1, 'list' => 'text'], key: 'list', max: 4, entry: $some));
		$this->assertSame(expected: $bare, actual: $keep->keep(collection: $bare, key: 'list', max: 4, entry: $some));
	}//end testTheKeyGoesWhenNothingSurvives()
}//end class
