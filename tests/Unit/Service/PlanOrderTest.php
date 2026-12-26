<?php

/**
 * Plan Order Test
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

use OCA\Portaliq\Service\PlanOrder;
use PHPUnit\Framework\TestCase;

/**
 * The order summary of REQ-CPO-003.
 */
class PlanOrderTest extends TestCase {
	private function change(string $start): array {
		return ['monthlyCents' => 142000, 'start' => $start, 'purchaseNumber' => ' NW-2026-0133 ', 'organisation' => 'Noorderwaard'];
	}//end change()

	public function testMoreStorageShowsSumNowAndAfter(): void {
		$s = (new PlanOrder())->summary(current: ['monthlyCents' => 134000], change: $this->change('2027-01-01'));
		$this->assertSame(134000, $s['beforeCents']);
		$this->assertSame(142000, $s['afterCents']);
		$this->assertSame(8000, $s['extraCents']);
		$this->assertSame('NW-2026-0133', $s['purchaseNumber']);
	}//end testMoreStorageShowsSumNowAndAfter()

	public function testStartOnFirstOfMonthBillsTheWholeExtraOnThatInvoice(): void {
		$s = (new PlanOrder())->summary(current: ['monthlyCents' => 134000], change: $this->change('2027-01-01'));
		$this->assertSame(['month' => '2027-01', 'cents' => 8000], $s['firstInvoice']);
	}//end testStartOnFirstOfMonthBillsTheWholeExtraOnThatInvoice()

	public function testMidMonthStartIsProratedByDays(): void {
		$s = (new PlanOrder())->summary(current: ['monthlyCents' => 134000], change: $this->change('2027-01-16'));
		// 16 of 31 days left, 8000 * 16 / 31 = 4129.03.
		$this->assertSame(4129, $s['firstInvoice']['cents']);
	}//end testMidMonthStartIsProratedByDays()

	public function testUnusableInputGivesNoSummary(): void {
		$order = new PlanOrder();
		$this->assertNull($order->summary(current: [], change: $this->change('2027-01-01')));
		$this->assertNull($order->summary(current: ['monthlyCents' => 1], change: $this->change('not a date')));
	}//end testUnusableInputGivesNoSummary()

	public function testTicketNamesTheOrderForTheOperator(): void {
		$order  = new PlanOrder();
		$s      = $order->summary(current: ['monthlyCents' => 134000], change: $this->change('2027-01-01'));
		$ticket = $order->ticket(summary: $s);
		$this->assertSame('order', $ticket['category']);
		$this->assertStringContainsString('NW-2026-0133', $ticket['body']);
		$this->assertStringContainsString('Noorderwaard', $ticket['title']);
	}//end testTicketNamesTheOrderForTheOperator()
}//end class
