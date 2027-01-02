<?php

/**
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Kernel\Support;

use OCA\Portaliq\Kernel\Support\RowMap;
use PHPUnit\Framework\TestCase;

/**
 * RowMap turns a mapper row into a map.
 *
 * @spec exclude shared row normalisation, no behaviour of its own
 */
class RowMapTest extends TestCase {

	/**
	 * An array comes back as it is.
	 *
	 * @return void
	 */
	public function testAnArrayIsReturnedAsItIs(): void {
		$this->assertSame(['subjectRef' => 's-1'], RowMap::of(row: ['subjectRef' => 's-1']));
	}//end testAnArrayIsReturnedAsItIs()

	/**
	 * An entity is read through its jsonSerialize().
	 *
	 * @return void
	 */
	public function testAnEntityIsReadThroughItsSerialisation(): void {
		$entity = new class implements \JsonSerializable {
			public function jsonSerialize(): array {
				return ['status' => 'active'];
			}
		};

		$this->assertSame(['status' => 'active'], RowMap::of(row: $entity));
	}//end testAnEntityIsReadThroughItsSerialisation()

	/**
	 * Anything that is not and does not give a map is null.
	 *
	 * @return void
	 */
	public function testAnythingElseIsNull(): void {
		$scalarEntity = new class implements \JsonSerializable {
			public function jsonSerialize(): string {
				return 'not a map';
			}
		};

		$this->assertNull(RowMap::of(row: 'row'));
		$this->assertNull(RowMap::of(row: null));
		$this->assertNull(RowMap::of(row: new \stdClass()));
		$this->assertNull(RowMap::of(row: $scalarEntity));
	}//end testAnythingElseIsNull()
}//end class
