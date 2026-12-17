<?php

/**
 * Plan Quote Test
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PlanQuote;
use PHPUnit\Framework\TestCase;

/**
 * Tests the calculator sum of REQ-CPO-001.
 */
class PlanQuoteTest extends TestCase {
	/**
	 * A small catalogue: Gemeente at 3 euro per user, storage at 80 euro.
	 *
	 * @return array<string, mixed>
	 */
	private function catalogue(): array {
		return [
			'plans'   => ['gemeente' => ['perUserCents' => 300]],
			'options' => ['storage' => ['monthlyCents' => 8000]],
		];
	}//end catalogue()

	/**
	 * Gemeente, 420 users and extra storage sum to 1340 euro, 3,19 per user.
	 *
	 * @return void
	 */
	public function testSumsTheChoice(): void {
		$quote = (new PlanQuote())->quote(
			catalogue: $this->catalogue(),
			choice: ['plan' => 'gemeente', 'users' => 420, 'options' => ['storage']]
		);

		$this->assertSame(126000, $quote['lines'][0]['cents']);
		$this->assertSame(8000, $quote['lines'][1]['cents']);
		$this->assertSame(134000, $quote['monthlyCents']);
		$this->assertSame(319, $quote['perUserCents']);
	}//end testSumsTheChoice()

	/**
	 * An unknown package, option or a missing user count gives no quote.
	 *
	 * @return void
	 */
	public function testNoQuoteWhenThePriceIsUnknown(): void {
		$rule = new PlanQuote();
		$cat  = $this->catalogue();

		$this->assertNull($rule->quote(catalogue: $cat, choice: ['plan' => 'nope', 'users' => 5]));
		$this->assertNull($rule->quote(catalogue: $cat, choice: ['plan' => 'gemeente', 'users' => 0]));
		$this->assertNull($rule->quote(catalogue: [], choice: ['plan' => 'gemeente', 'users' => 5]));
		$this->assertNull(
			$rule->quote(catalogue: $cat, choice: ['plan' => 'gemeente', 'users' => 5, 'options' => ['ghost']])
		);
	}//end testNoQuoteWhenThePriceIsUnknown()

	/**
	 * The yearly term sums the yearly prices, and a line without one gives no quote (Q5).
	 *
	 * @return void
	 */
	public function testYearlyTerm(): void {
		$rule = new PlanQuote();
		$cat  = [
			'plans'   => ['gemeente' => ['perUserCents' => 300, 'perUserYearlyCents' => 3240]],
			'options' => ['storage' => ['monthlyCents' => 8000, 'yearlyCents' => 86400], 'support' => ['monthlyCents' => 5000]],
		];

		$year = $rule->quote(catalogue: $cat, choice: ['plan' => 'gemeente', 'users' => 10, 'options' => ['storage'], 'term' => 'year']);
		$this->assertSame('year', $year['term']);
		$this->assertSame(118800, $year['yearlyCents']);
		$this->assertSame(118800, $year['totalCents']);
		$this->assertArrayNotHasKey('monthlyCents', $year);
		$this->assertNull($rule->quote(catalogue: $cat, choice: ['plan' => 'gemeente', 'users' => 10, 'options' => ['support'], 'term' => 'year']));

		$month = $rule->quote(catalogue: $cat, choice: ['plan' => 'gemeente', 'users' => 10, 'options' => ['support']]);
		$this->assertSame('month', $month['term']);
		$this->assertSame(8000, $month['monthlyCents']);
	}//end testYearlyTerm()
}//end class
