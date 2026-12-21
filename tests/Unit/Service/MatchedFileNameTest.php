<?php

/**
 * MatchedFileName: the bare, bounded file name a match names.
 *
 * @category Tests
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

use OCA\Portaliq\Service\MatchedFileName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The matched file name.
 *
 * @covers \OCA\Portaliq\Service\MatchedFileName
 */
class MatchedFileNameTest extends TestCase {
	/**
	 * Inputs that name no file.
	 *
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function noNames(): array {
		return [
			'missing'      => [[]],
			'not a string' => [['matchedFile' => 42]],
			'empty'        => [['matchedFile' => '']],
			'only spaces'  => [['matchedFile' => '   ']],
			'only a slash' => [['matchedFile' => '/']],
		];
	}//end noNames()

	/**
	 * Without a usable name the answer is null.
	 *
	 * @param array<string, mixed> $self The object's @self.
	 *
	 * @return void
	 */
	#[DataProvider('noNames')]
	public function testNoNameIsNull(array $self): void {
		self::assertNull((new MatchedFileName())->nameIn(self: $self));
	}//end testNoNameIsNull()

	/**
	 * A path keeps only its base name, from either kind of separator, trimmed.
	 *
	 * @return void
	 */
	public function testOnlyTheBaseNameIsKept(): void {
		$names = new MatchedFileName();

		self::assertSame('report.pdf', $names->nameIn(self: ['matchedFile' => '/files/2026/report.pdf']));
		self::assertSame('scan.png', $names->nameIn(self: ['matchedFile' => 'C:\\Users\\a\\scan.png']));
		self::assertSame('note.txt', $names->nameIn(self: ['matchedFile' => ' note.txt ']));
	}//end testOnlyTheBaseNameIsKept()

	/**
	 * A long name is cut at the maximum length, counting characters not bytes.
	 *
	 * @return void
	 */
	public function testALongNameIsCutAtTheMaximum(): void {
		$name = (new MatchedFileName())->nameIn(self: ['matchedFile' => str_repeat('é', 300)]);

		self::assertSame(MatchedFileName::MAX_LENGTH, mb_strlen((string) $name));
		self::assertSame(str_repeat('é', 255), $name);
	}//end testALongNameIsCutAtTheMaximum()
}//end class
