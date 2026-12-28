<?php

/**
 * FileAnswer: checks and stores the answer of a `file` field.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\FileAnswer;
use OCA\Portaliq\Service\Intake\PortalFormValidator;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A file answer is a short list of named base64 data addresses; anything else
 * is refused, and a stored answer keeps only name, type, size and data.
 *
 * @covers \OCA\Portaliq\Service\Intake\FileAnswer
 */
final class FileAnswerTest extends TestCase {

	private FileAnswer $answer;

	protected function setUp(): void {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(
			static fn (string $text, array $params = []): string => vsprintf($text, $params)
		);
		$this->answer = new FileAnswer($l10n);
	}

	public function testAValidListIsAccepted(): void {
		$this->assertNull($this->answer->error([
			['name' => 'a.pdf', 'data' => 'data:application/pdf;base64,' . base64_encode('hello')],
			['name' => 'b.txt', 'data' => 'data:;base64,'],
		]));
		$this->assertNull($this->answer->error([]));
	}

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function refusedAnswers(): array {
		$ok = ['name' => 'a.txt', 'data' => 'data:text/plain;base64,aGk='];
		return [
			'not an array' => ['x'],
			'not a list' => [['a' => $ok]],
			'too many files' => [array_fill(0, PortalFormValidator::MAX_FILES + 1, $ok)],
			'file not an array' => [['x']],
			'no name' => [[['data' => $ok['data']]]],
			'blank name' => [[['name' => '  ', 'data' => $ok['data']]]],
			'data not a string' => [[['name' => 'a', 'data' => 5]]],
			'not a data address' => [[['name' => 'a', 'data' => 'http://x']]],
			'bad base64' => [[['name' => 'a', 'data' => 'data:text/plain;base64,!!!']]],
		];
	}

	#[DataProvider('refusedAnswers')]
	public function testARefusedAnswerAsksForTheFilesAgain(mixed $value): void {
		$this->assertSame('Choose the files again.', $this->answer->error($value));
	}

	public function testATooLargeFileIsNamed(): void {
		$big = str_repeat('a', PortalFormValidator::MAX_FILE_BYTES + 1);
		$this->assertSame(
			'The file big.bin is larger than 2 MB. Choose a smaller file.',
			$this->answer->error([['name' => 'big.bin', 'data' => 'data:;base64,' . base64_encode($big)]])
		);
	}

	public function testAFileOfExactlyTheLimitIsAccepted(): void {
		$max = str_repeat('a', PortalFormValidator::MAX_FILE_BYTES);
		$this->assertNull($this->answer->error([['name' => 'max.bin', 'data' => 'data:;base64,' . base64_encode($max)]]));
	}

	public function testStoredKeepsOnlyTheKnownFields(): void {
		$this->assertSame(
			[
				['name' => 'a.pdf', 'type' => 'application/pdf', 'size' => 12, 'data' => 'data:x'],
				['name' => 'b', 'type' => '', 'size' => 0, 'data' => 'data:y'],
			],
			$this->answer->stored([
				['name' => ' a.pdf ', 'type' => 'application/pdf', 'size' => '12', 'data' => 'data:x', 'extra' => 'gone'],
				['name' => 'b', 'data' => 'data:y'],
			])
		);
	}

	public function testStoredPassesANonListThrough(): void {
		$this->assertSame('raw', $this->answer->stored('raw'));
		$this->assertNull($this->answer->stored(null));
	}
}
