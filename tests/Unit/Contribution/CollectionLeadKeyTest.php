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
	/**
	 * A lead may say a `none` sentence and hold all of a list of conditions,
	 * one of them on a key of a projected object field (board
	 * conduction/PtTickets "Alles binnen de afgesproken tijd.").
	 *
	 * @return void
	 */
	public function testNoneAndAllConditionsStay(): void {
		$key   = new CollectionLeadKey();
		$where = [
			['field' => 'status', 'values' => ['open']],
			['field' => 'agreement.state', 'values' => ['breached']],
		];
		$this->assertSame(
			expected: ['none' => 'Alles binnen de afgesproken tijd.', 'where' => $where],
			actual: $key->normalise(
				collection: ['fields' => ['status', 'agreement'], 'lead' => ['none' => ' Alles binnen de afgesproken tijd. ', 'where' => $where]]
			)['lead']
		);
		// A none text with a place, a key of an unprojected field, a path two keys deep or a bad condition in the list drop.
		$this->assertSame(expected: ['fields' => ['a']], actual: $key->normalise(collection: ['fields' => ['a'], 'lead' => ['none' => '{a} ok']]));
		foreach (['secret.state', 'agreement.state.deep'] as $field) {
			$bad = $key->normalise(collection: ['fields' => ['agreement'], 'lead' => ['none' => 'x', 'where' => ['field' => $field, 'values' => ['b']]]]);
			$this->assertSame(expected: ['fields' => ['agreement']], actual: $bad, message: $field);
		}

		$twoWheres = [['field' => 'status', 'values' => ['open']], ['field' => 'status', 'values' => []]];
		$oneBad    = $key->normalise(collection: ['fields' => ['status'], 'lead' => ['none' => 'x', 'where' => $twoWheres]]);
		$this->assertSame(expected: ['fields' => ['status']], actual: $oneBad);
	}//end testNoneAndAllConditionsStay()
	/**
	 * A `where` that is no condition, a list of more than three conditions or
	 * a list holding something other than a condition drops the lead.
	 *
	 * @return void
	 */
	public function testMalformedConditionsDropTheLead(): void {
		$key       = new CollectionLeadKey();
		$condition = ['field' => 'a', 'values' => ['x']];
		foreach (['where' => 'a', 'four' => [$condition, $condition, $condition, $condition], 'scalar' => [$condition, 'a']] as $case => $where) {
			$normalised = $key->normalise(collection: ['fields' => ['a'], 'lead' => ['none' => 'x', 'where' => $where]]);
			$this->assertSame(expected: ['fields' => ['a']], actual: $normalised, message: $case);
		}
	}//end testMalformedConditionsDropTheLead()

	/**
	 * An average sentence keeps its two moments, its text with `{average}` as
	 * its only place and its month; anything malformed drops it (board
	 * conduction/PtHome "Reactietijd deze maand: 1 uur 40.").
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/portal-contribution-contract/spec.md#requirement-a-lead-sentence-may-say-the-mean-time-between-two-moments
	 */
	public function testAverageSentenceStays(): void {
		$key     = new CollectionLeadKey();
		$fields  = ['occurredAt', 'firstResponseAt', 'status'];
		$average = ['from' => 'occurredAt', 'to' => 'firstResponseAt'];
		$since   = ['field' => 'occurredAt', 'period' => 'month'];
		$lead    = ['average' => $average, 'since' => $since, 'text' => ' Reactietijd deze maand: {average}. '];

		$kept = $key->normalise(collection: ['fields' => $fields, 'lead' => [['many' => '{count} open.'], $lead]])['lead'];
		$this->assertSame(expected: ['many' => '{count} open.'], actual: $kept[0]);
		$this->assertSame(expected: ['average' => $average, 'text' => 'Reactietijd deze maand: {average}.', 'since' => $since], actual: $kept[1]);

		$bad = [
			'other place'      => [...$lead, 'text' => '{average} van {status}'],
			'no place'         => [...$lead, 'text' => 'Snel.'],
			'unprojected'      => [...$lead, 'average' => ['from' => 'occurredAt', 'to' => 'secretAt']],
			'no to'            => [...$lead, 'average' => ['from' => 'occurredAt']],
			'unknown period'   => [...$lead, 'since' => ['field' => 'occurredAt', 'period' => 'year']],
			'average no array' => [...$lead, 'average' => 'occurredAt'],
		];
		foreach ($bad as $case => $declared) {
			$normalised = $key->normalise(collection: ['fields' => $fields, 'lead' => $declared]);
			$this->assertSame(expected: ['fields' => $fields], actual: $normalised, message: $case);
		}
	}//end testAverageSentenceStays()
}//end class
