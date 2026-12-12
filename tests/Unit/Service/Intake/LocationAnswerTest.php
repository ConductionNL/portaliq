<?php

/**
 * A place answer: an address and an optional point on the sketch.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\LocationAnswer;
use OCP\IL10N;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Intake\LocationAnswer
 */
#[CoversClass(LocationAnswer::class)]
final class LocationAnswerTest extends TestCase {
	private LocationAnswer $answer;

	/**
	 * A pass-through translator.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);
		$this->answer = new LocationAnswer($l10n);
	}//end setUp()

	/**
	 * Anything but an object with an address asks for the address.
	 *
	 * @return void
	 */
	public function testNoAddressIsRefused(): void {
		$ask = 'Search the address or describe the place.';
		$this->assertSame($ask, $this->answer->error('Markt 1'));
		$this->assertSame($ask, $this->answer->error(['Markt 1']));
		$this->assertSame($ask, $this->answer->error(['address' => 12]));
		$this->assertSame($ask, $this->answer->error(['address' => '   ']));
	}//end testNoAddressIsRefused()

	/**
	 * An address longer than 300 characters (after trimming) is too long; 300 is fine.
	 *
	 * @return void
	 */
	public function testAnAddressOverTheLimitIsTooLong(): void {
		$this->assertSame('This answer is too long.', $this->answer->error(['address' => str_repeat('é', 301)]));
		$this->assertNull($this->answer->error(['address' => '  ' . str_repeat('é', 300) . '  ']));
	}//end testAnAddressOverTheLimitIsTooLong()

	/**
	 * A point must be x and y, each a number from 0 to 1; none at all is fine.
	 *
	 * @return void
	 */
	public function testAPointOutsideTheSketchIsRefused(): void {
		$again = 'Put the marker on the map again.';
		$this->assertNull($this->answer->error(['address' => 'Markt 1']));
		$this->assertNull($this->answer->error(['address' => 'Markt 1', 'point' => ['x' => 0, 'y' => 1]]));
		$this->assertNull($this->answer->error(['address' => 'Markt 1', 'point' => ['x' => 0.25, 'y' => 0.75]]));
		$this->assertSame($again, $this->answer->error(['address' => 'Markt 1', 'point' => 'here']));
		$this->assertSame($again, $this->answer->error(['address' => 'Markt 1', 'point' => ['x' => '0.5', 'y' => 0.5]]));
		$this->assertSame($again, $this->answer->error(['address' => 'Markt 1', 'point' => ['x' => 0.5]]));
		$this->assertSame($again, $this->answer->error(['address' => 'Markt 1', 'point' => ['x' => -0.1, 'y' => 0.5]]));
		$this->assertSame($again, $this->answer->error(['address' => 'Markt 1', 'point' => ['x' => 0.5, 'y' => 1.01]]));
	}//end testAPointOutsideTheSketchIsRefused()

	/**
	 * The stored place keeps the trimmed address and a rounded point, nothing else.
	 *
	 * @return void
	 */
	public function testStoredKeepsAddressAndRoundedPoint(): void {
		$this->assertSame(
			['address' => 'Markt 1', 'point' => ['x' => 0.1235, 'y' => 1.0]],
			$this->answer->stored(['address' => ' Markt 1 ', 'point' => ['x' => 0.123456, 'y' => 1], 'extra' => 'dropped'])
		);
		$this->assertSame(
			['address' => 'Markt 1', 'point' => null],
			$this->answer->stored(['address' => 'Markt 1', 'point' => ['x' => 2, 'y' => 0]])
		);
		$this->assertSame(
			['address' => 'Markt 1', 'point' => null],
			$this->answer->stored(['address' => 'Markt 1', 'point' => 'here'])
		);
	}//end testStoredKeepsAddressAndRoundedPoint()

	/**
	 * Something that is no place is stored as it came.
	 *
	 * @return void
	 */
	public function testStoredLeavesANonPlaceAlone(): void {
		$this->assertSame('Markt 1', $this->answer->stored('Markt 1'));
		$this->assertSame(['address' => 5], $this->answer->stored(['address' => 5]));
	}//end testStoredLeavesANonPlaceAlone()
}//end class
