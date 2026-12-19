<?php

/**
 * CollectionLeadKey: a collection's sentence above its table, kept fail-closed.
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

use OCA\Portaliq\Contribution\CollectionLeadKey;
use PHPUnit\Framework\TestCase;

/**
 * The collection lead.
 */
class CollectionLeadKeyTest extends TestCase {
	/**
	 * A well-formed lead stays, trimmed.
	 *
	 * @return void
	 */
	public function testWellFormedLeadStays(): void {
		$normalised = (new CollectionLeadKey())->normalise(
			collection: [
				'fields' => ['grossAmount', 'dueDate', 'lifecycleState'],
				'lead'   => [
					'one'   => ' One invoice is open: {grossAmount:currency}, due before {dueDate:date}. ',
					'many'  => '{count} invoices are open.',
					'where' => ['field' => 'lifecycleState', 'values' => ['issued', 4]],
				],
			]
		);
		$this->assertSame(
			expected: [
				'one'   => 'One invoice is open: {grossAmount:currency}, due before {dueDate:date}.',
				'many'  => '{count} invoices are open.',
				'where' => ['field' => 'lifecycleState', 'values' => ['issued']],
			],
			actual: $normalised['lead']
		);
	}//end testWellFormedLeadStays()

	/**
	 * A text naming an unprojected field or a place other than {count} in
	 * `many` goes; the other half stays.
	 *
	 * @return void
	 */
	public function testABadHalfGoes(): void {
		$key = new CollectionLeadKey();
		$this->assertSame(
			expected: ['many' => '{count} open.'],
			actual: $key->normalise(collection: ['fields' => ['a'], 'lead' => ['one' => 'Secret {bsn}', 'many' => '{count} open.']])['lead']
		);
		$this->assertSame(
			expected: ['one' => 'Open: {a}'],
			actual: $key->normalise(collection: ['fields' => ['a'], 'lead' => ['one' => 'Open: {a}', 'many' => '{count} of {a}']])['lead']
		);
	}//end testABadHalfGoes()

	/**
	 * A lead that is no object, holds no usable text or whose condition does
	 * not hold leaves no key.
	 *
	 * @return void
	 */
	public function testNothingUsableLeavesNoKey(): void {
		$key = new CollectionLeadKey();
		$this->assertSame(expected: ['fields' => ['a']], actual: $key->normalise(collection: ['fields' => ['a'], 'lead' => 'a']));
		$this->assertSame(expected: ['fields' => ['a']], actual: $key->normalise(collection: ['fields' => ['a'], 'lead' => ['one' => ' ']]));
		$badWhere = $key->normalise(collection: ['fields' => ['a'], 'lead' => ['one' => 'x', 'where' => ['field' => 'a', 'values' => []]]]);
		$this->assertSame(expected: ['fields' => ['a']], actual: $badWhere);
		$this->assertSame(expected: ['id' => 'c'], actual: $key->normalise(collection: ['id' => 'c']));
	}//end testNothingUsableLeavesNoKey()
	/**
	 * A list of leads keeps its well-formed sentences in order, at most four
	 * (board conduction/PtTickets "3 open. 1 wacht op je antwoord.").
	 *
	 * @return void
	 */
	public function testAListKeepsItsWellFormedSentences(): void {
		$key   = new CollectionLeadKey();
		$where = ['field' => 'status', 'values' => ['open']];
		$leads = $key->normalise(
			collection: [
				'fields' => ['status'],
				'lead'   => [
					['many' => ' {count} open. ', 'where' => $where],
					['one' => 'Secret {bsn}'],
					'not a lead',
					['one' => '1 wacht op je antwoord.', 'many' => '{count} wachten op je antwoord.', 'where' => ['field' => 'status', 'values' => ['waiting']]],
					['many' => '{count} a.'],
					['many' => '{count} b.'],
					['many' => '{count} c.'],
				],
			]
		)['lead'];
		$this->assertSame(
			expected: [
				['many' => '{count} open.', 'where' => $where],
				['one' => '1 wacht op je antwoord.', 'many' => '{count} wachten op je antwoord.', 'where' => ['field' => 'status', 'values' => ['waiting']]],
				['many' => '{count} a.'],
				['many' => '{count} b.'],
			],
			actual: $leads
		);
		$this->assertSame(expected: ['fields' => ['a']], actual: $key->normalise(collection: ['fields' => ['a'], 'lead' => [['one' => ' ']]]));
		$this->assertSame(expected: ['fields' => ['a']], actual: $key->normalise(collection: ['fields' => ['a'], 'lead' => []]));
	}//end testAListKeepsItsWellFormedSentences()
}//end class
