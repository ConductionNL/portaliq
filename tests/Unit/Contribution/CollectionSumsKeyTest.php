<?php

/**
 * CollectionSumsKey: a collection's sums under its table, kept fail-closed.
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

use OCA\Portaliq\Contribution\CollectionSumsKey;
use PHPUnit\Framework\TestCase;

/**
 * The collection sums.
 */
class CollectionSumsKeyTest extends TestCase {
	/**
	 * Well-formed sums stay; a malformed one, one on a field the collection
	 * does not project and one whose condition does not hold go.
	 *
	 * @return void
	 */
	public function testWellFormedSumsStay(): void {
		$normalised = (new CollectionSumsKey())->normalise(
			collection: [
				'fields' => ['grossAmount', 'lifecycleState'],
				'sums'   => [
					['label' => ' Paid so far ', 'field' => 'grossAmount', 'where' => ['field' => 'lifecycleState', 'values' => ['paid', 3, '']]],
					['label' => 'All', 'field' => 'grossAmount'],
					['label' => 'Secret', 'field' => 'bsn'],
					['label' => '', 'field' => 'grossAmount'],
					['label' => 'Bad where', 'field' => 'grossAmount', 'where' => ['field' => 'lifecycleState', 'values' => []]],
					'grossAmount',
				],
			]
		);
		$this->assertSame(
			expected: [
				['label' => 'Paid so far', 'field' => 'grossAmount', 'where' => ['field' => 'lifecycleState', 'values' => ['paid']]],
				['label' => 'All', 'field' => 'grossAmount'],
			],
			actual: $normalised['sums']
		);
	}//end testWellFormedSumsStay()

	/**
	 * Sums that are no list, or of which none holds, leave no key.
	 *
	 * @return void
	 */
	public function testNothingUsableLeavesNoKey(): void {
		$key = new CollectionSumsKey();
		$this->assertSame(expected: ['fields' => ['a']], actual: $key->normalise(collection: ['fields' => ['a'], 'sums' => 'a']));
		$noneHolds = $key->normalise(collection: ['fields' => ['a'], 'sums' => [['label' => 'X', 'field' => 'b']]]);
		$this->assertSame(expected: ['fields' => ['a']], actual: $noneHolds);
		$this->assertSame(expected: ['id' => 'c'], actual: $key->normalise(collection: ['id' => 'c']));
	}//end testNothingUsableLeavesNoKey()

	/**
	 * A label that is not a string, is blank or is over the length limit drops its sum.
	 *
	 * @return void
	 */
	public function testALabelThatIsNotAShortTextDropsItsSum(): void {
		$key  = new CollectionSumsKey();
		$sums = [
			['label' => 5, 'field' => 'a'],
			['label' => '   ', 'field' => 'a'],
			['label' => str_repeat('x', 201), 'field' => 'a'],
			['label' => str_repeat('x', 200), 'field' => 'a'],
		];

		$result = $key->normalise(collection: ['fields' => ['a'], 'sums' => $sums]);

		$this->assertSame(expected: [['label' => str_repeat('x', 200), 'field' => 'a']], actual: $result['sums']);
	}//end testALabelThatIsNotAShortTextDropsItsSum()

	/**
	 * Each malformed sum goes on its own: not a map, a field that is no field
	 * name, a condition that is not a map, and a condition with no usable value.
	 *
	 * @return void
	 */
	public function testEachMalformedSumGoesOnItsOwn(): void {
		$key = new CollectionSumsKey();
		$all = ['label' => 'All', 'field' => 'amount'];
		foreach ([
			'not a map'        => 'amount',
			'not a field name' => ['label' => 'X', 'field' => 'a b'],
			'field no string'  => ['label' => 'X', 'field' => 7],
			'where no map'     => ['label' => 'X', 'field' => 'amount', 'where' => 'state'],
			'where bad field'  => ['label' => 'X', 'field' => 'amount', 'where' => ['field' => '', 'values' => ['a']]],
			'where no values'  => ['label' => 'X', 'field' => 'amount', 'where' => ['field' => 'state', 'values' => [1, '', str_repeat('x', 201)]]],
		] as $case => $sum) {
			$this->assertSame(
				expected: ['sums' => [$all]],
				actual: $key->normalise(collection: ['sums' => [$sum, $all]]),
				message: $case
			);
		}
	}//end testEachMalformedSumGoesOnItsOwn()
}//end class
