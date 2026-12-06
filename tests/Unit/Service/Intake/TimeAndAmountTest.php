<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\TimeAndAmount;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A time of day and an amount in euro as a resident types them (board FormFields).
 */
#[CoversClass(TimeAndAmount::class)]
class TimeAndAmountTest extends TestCase {
	/**
	 * Hours and minutes with a colon or a point; a time past 23:59 is none.
	 *
	 * @return void
	 */
	public function testATimeIsHoursAndMinutes(): void {
		$read = new TimeAndAmount();

		$this->assertSame('14:30', $read->timeOf('14:30'));
		$this->assertSame('09:05', $read->timeOf(' 9:05 '));
		$this->assertSame('14:30', $read->timeOf('14.30'));
		$this->assertNull($read->timeOf('24:00'));
		$this->assertNull($read->timeOf('14:60'));
		$this->assertNull($read->timeOf('half drie'));
		$this->assertNull($read->timeOf(1430));
	}//end testATimeIsHoursAndMinutes()

	/**
	 * Dutch and point decimals, thousands points and the euro sign; stored with two decimals.
	 *
	 * @return void
	 */
	public function testAnAmountIsReadAsADutchResidentTypesIt(): void {
		$read = new TimeAndAmount();

		$this->assertSame('125.00', $read->amountOf('125,00'));
		$this->assertSame('125.00', $read->amountOf('125'));
		$this->assertSame('125.50', $read->amountOf('€ 125,5'));
		$this->assertSame('1250.50', $read->amountOf('1.250,50'));
		$this->assertSame('1250.00', $read->amountOf('1.250'));
		$this->assertSame('125.00', $read->amountOf('125.00'));
		$this->assertSame('0.75', $read->amountOf('0,75'));
		$this->assertSame('12.00', $read->amountOf(12));
		$this->assertNull($read->amountOf('-5'));
		$this->assertNull($read->amountOf('12,345'));
		$this->assertNull($read->amountOf('twaalf'));
		$this->assertNull($read->amountOf(['125']));
	}//end testAnAmountIsReadAsADutchResidentTypesIt()
}//end class
