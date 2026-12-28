<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\TickAnswer;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @covers \OCA\Portaliq\Service\Intake\TickAnswer
 */
class TickAnswerTest extends TestCase {
	public function testErrorIsAlwaysNull(): void {
		$tick = new TickAnswer();
		$this->assertNull($tick->error('anything'));
		$this->assertNull($tick->error(null));
		$this->assertSame('checkbox', TickAnswer::TYPE);
	}

	#[DataProvider('storedCases')]
	public function testStored(mixed $value, bool $expected): void {
		$this->assertSame($expected, (new TickAnswer())->stored($value));
	}

	public static function storedCases(): array {
		return [
			'true' => [true, true],
			'string true' => ['true', true],
			'on' => ['on', true],
			'one' => [1, true],
			'false' => [false, false],
			'garbage' => ['banana', false],
			'null' => [null, false],
		];
	}
}
