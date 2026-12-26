<?php

/**
 * Unit tests for CollectionLeadAverage: the "average" sentence of a collection lead.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Pure normalisation of a declared portal contribution, no functional requirement of its own.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\CollectionLeadAverage;
use PHPUnit\Framework\TestCase;

/**
 * An average of the time between two fields, said in a sentence.
 */
class CollectionLeadAverageTest extends TestCase {

	/**
	 * A declared average with both fields and a text with the {average} place is kept.
	 *
	 * @return void
	 */
	public function testValidAverageIsKept(): void {
		$lead = (new CollectionLeadAverage())->sentence(
			['average' => ['from' => 'opened', 'to' => 'closed'], 'text' => ' Takes {average} on average '],
			['opened', 'closed']
		);

		$this->assertSame(['average' => ['from' => 'opened', 'to' => 'closed'], 'text' => 'Takes {average} on average'], $lead);
	}

	/**
	 * A field that is not projected makes the sentence disappear.
	 *
	 * @return void
	 */
	public function testUnprojectedFieldDropsTheSentence(): void {
		$declared = ['average' => ['from' => 'opened', 'to' => 'closed'], 'text' => '{average}'];

		$this->assertSame([], (new CollectionLeadAverage())->sentence($declared, ['opened']));
	}

	/**
	 * The text must use the {average} place and no other.
	 *
	 * @return void
	 */
	public function testTextMustUseOnlyTheAveragePlace(): void {
		$average = ['from' => 'a', 'to' => 'b'];
		$lead = new CollectionLeadAverage();

		$this->assertSame([], $lead->sentence(['average' => $average, 'text' => 'No place'], null));
		$this->assertSame([], $lead->sentence(['average' => $average, 'text' => '{average} and {count}'], null));
		$this->assertSame([], $lead->sentence(['average' => $average, 'text' => '   '], null));
		$this->assertSame([], $lead->sentence(['average' => $average, 'text' => str_repeat('x', 1001) . '{average}'], null));
		$this->assertSame([], $lead->sentence(['average' => ['from' => 'a'], 'text' => '{average}'], null));
	}

	/**
	 * A "since" with a known field and the month period is kept, anything else drops the sentence.
	 *
	 * @return void
	 */
	public function testSinceIsKeptOrDropsTheWholeSentence(): void {
		$base = ['average' => ['from' => 'a', 'to' => 'b'], 'text' => '{average}'];
		$lead = new CollectionLeadAverage();

		$this->assertSame(
			['field' => 'closed', 'period' => 'month'],
			$lead->sentence($base + ['since' => ['field' => 'closed', 'period' => 'month']], null)['since']
		);
		$this->assertSame([], $lead->sentence($base + ['since' => ['field' => 'closed', 'period' => 'year']], null));
		$this->assertSame([], $lead->sentence($base + ['since' => 'month'], null));
	}
}//end class
