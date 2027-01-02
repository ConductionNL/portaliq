<?php

/**
 * ObjectRowNormaliser::normalisedRows: the rows that normalise, in order.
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
 *
 * @spec exclude Test of a shared row helper; the @spec of each calling method covers the behaviour it reads for.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use JsonSerializable;
use OCA\Portaliq\Service\ObjectRowNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * Arrays and serialisable entities are kept, everything else is left out.
 */
class ObjectRowNormaliserRowsTest extends TestCase {
	/**
	 * Arrays and entities stay, in order; a scalar and a plain object are dropped.
	 *
	 * @return void
	 */
	public function testOnlyRowsThatNormaliseAreKeptInOrder(): void {
		$entity = new class () implements JsonSerializable {
			/**
			 * The entity as an array.
			 *
			 * @return array<string, string>
			 */
			public function jsonSerialize(): array {
				return ['id' => 'b'];
			}//end jsonSerialize()
		};
		$reader = new class () {
			use ObjectRowNormaliser;

			/**
			 * The trait's rows helper, made callable.
			 *
			 * @param array<int|string, mixed> $rows The raw rows.
			 *
			 * @return array<int, array<string, mixed>>
			 */
			public function all(array $rows): array {
				return $this->normalisedRows(rows: $rows);
			}//end all()
		};

		$this->assertSame(
			expected: [['id' => 'a'], ['id' => 'b'], ['id' => 'c']],
			actual: $reader->all(rows: [['id' => 'a'], 'scalar', $entity, new \stdClass(), null, 'k' => ['id' => 'c']])
		);
		$this->assertSame(expected: [], actual: $reader->all(rows: []));
	}//end testOnlyRowsThatNormaliseAreKeptInOrder()
}//end class
