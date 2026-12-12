<?php

/**
 * CollectionDetailNotesKey: the notes under a record's card, kept fail-closed.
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

use OCA\Portaliq\Contribution\CollectionDetailNotesKey;
use PHPUnit\Framework\TestCase;

/**
 * The detail notes.
 */
class CollectionDetailNotesKeyTest extends TestCase {
	/**
	 * Well-formed notes stay; one with a place on a field the collection does
	 * not project, one with an unknown render, one without text and one whose
	 * condition does not hold go.
	 *
	 * @return void
	 */
	public function testWellFormedNotesStay(): void {
		$transfer   = 'Transfer {grossAmount:currency} to {paymentAccountId:iban}, quoting {invoiceNumber}.';
		$normalised = (new CollectionDetailNotesKey())->normalise(
			collection: [
				'fields'      => ['grossAmount', 'paymentAccountId', 'invoiceNumber', 'lifecycleState'],
				'detailNotes' => [
					[
						'label'        => ' Rather transfer it yourself? ',
						'textTemplate' => $transfer,
						'where'        => ['field' => 'lifecycleState', 'values' => ['issued', 4, '']],
					],
					['textTemplate' => 'Number {invoiceNumber}'],
					['label' => 'Secret', 'textTemplate' => 'Your number {bsn}'],
					['label' => 'Odd', 'textTemplate' => 'Pay {grossAmount:html}'],
					['label' => 'Empty', 'textTemplate' => ' '],
					['label' => 'Bad where', 'textTemplate' => 'Number {invoiceNumber}', 'where' => ['field' => 'lifecycleState', 'values' => []]],
					'Number {invoiceNumber}',
				],
			]
		);
		$this->assertSame(
			expected: [
				[
					'label'        => 'Rather transfer it yourself?',
					'textTemplate' => $transfer,
					'where'        => ['field' => 'lifecycleState', 'values' => ['issued']],
				],
				['textTemplate' => 'Number {invoiceNumber}'],
			],
			actual: $normalised['detailNotes']
		);
	}//end testWellFormedNotesStay()

	/**
	 * Notes that are no list, or of which none holds, leave no key.
	 *
	 * @return void
	 */
	public function testNothingUsableLeavesNoKey(): void {
		$key = new CollectionDetailNotesKey();
		$this->assertSame(expected: ['fields' => ['a']], actual: $key->normalise(collection: ['fields' => ['a'], 'detailNotes' => 'a']));
		$noneHolds = $key->normalise(collection: ['fields' => ['a'], 'detailNotes' => [['textTemplate' => '{b}']]]);
		$this->assertSame(expected: ['fields' => ['a']], actual: $noneHolds);
		$this->assertSame(expected: ['id' => 'c'], actual: $key->normalise(collection: ['id' => 'c']));
	}//end testNothingUsableLeavesNoKey()
	/**
	 * A note that is no object, and one whose condition names no usable
	 * field or keeps no value, go; the rest stay.
	 *
	 * @return void
	 */
	public function testMalformedNotesAndConditionsGo(): void {
		$normalised = (new CollectionDetailNotesKey())->normalise(
			collection: [
				'fields'      => ['state'],
				'detailNotes' => [
					'Number {state}',
					['textTemplate' => 'Empty condition', 'where' => ['field' => 'state', 'values' => []]],
					['textTemplate' => 'Odd field', 'where' => ['field' => 'no spaces allowed', 'values' => ['a']]],
					['textTemplate' => 'Kept', 'where' => ['field' => 'state', 'values' => ['open']]],
				],
			]
		);

		$this->assertSame(
			expected: [['textTemplate' => 'Kept', 'where' => ['field' => 'state', 'values' => ['open']]]],
			actual: $normalised['detailNotes']
		);
	}//end testMalformedNotesAndConditionsGo()

	/**
	 * A condition that is no object, or names a field the collection does
	 * not project, is no condition.
	 *
	 * @return void
	 */
	public function testWhereRefusesANonObjectOrAnUnprojectedField(): void {
		$key = new CollectionDetailNotesKey();
		$this->assertSame(expected: [], actual: $key->where(where: 'state', projected: null));
		$this->assertSame(expected: [], actual: $key->where(where: ['field' => 7, 'values' => ['a']], projected: null));
		$this->assertSame(expected: [], actual: $key->where(where: ['field' => 'other', 'values' => ['a']], projected: ['state']));
		$this->assertSame(expected: ['field' => 'other', 'values' => ['a']], actual: $key->where(where: ['field' => 'other', 'values' => ['a']], projected: null));
	}//end testWhereRefusesANonObjectOrAnUnprojectedField()
}//end class
