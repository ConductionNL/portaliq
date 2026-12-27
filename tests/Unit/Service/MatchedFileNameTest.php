<?php

/**
 * Unit tests for the matched file name a search result carries.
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
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\MatchedFileName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The result says which file the term was found in, by name only.
 *
 * @covers \OCA\Portaliq\Service\MatchedFileName
 */
class MatchedFileNameTest extends TestCase {

	/**
	 * A name, a path and a Windows path all come out as the base name.
	 *
	 * @return array<string, array{0: mixed, 1: string|null}>
	 */
	public static function names(): array {
		return [
			'a plain name'              => ['rapport.pdf', 'rapport.pdf'],
			'a path inside an archive'  => ['archief/2026/rapport.pdf', 'rapport.pdf'],
			'a windows path'            => ['C:\\scans\\rapport.pdf', 'rapport.pdf'],
			'surrounding spaces'        => ['  rapport.pdf  ', 'rapport.pdf'],
			'no name'                   => [null, null],
			'a number'                  => [42, null],
			'an empty name'             => ['', null],
			'only spaces'               => ['   ', null],
			'only a slash'              => ['/', null],
		];
	}//end names()

	/**
	 * The name is the file's base name, or null when there is none.
	 *
	 * @param mixed       $matched  The row's `matchedFile`.
	 * @param string|null $expected The name the result carries.
	 *
	 * @return void
	 */
	#[DataProvider('names')]
	public function testTheResultCarriesTheBaseNameOnly(mixed $matched, ?string $expected): void {
		$name = (new MatchedFileName())->nameIn(self: ['matchedFile' => $matched]);

		$this->assertSame(expected: $expected, actual: $name);
	}//end testTheResultCarriesTheBaseNameOnly()

	/**
	 * A row without the key names no file.
	 *
	 * @return void
	 */
	public function testARowWithoutAMatchedFileNamesNone(): void {
		$this->assertNull(actual: (new MatchedFileName())->nameIn(self: ['id' => 'abc']));
	}//end testARowWithoutAMatchedFileNamesNone()

	/**
	 * A very long name is cut at the limit, in characters.
	 *
	 * @return void
	 */
	public function testALongNameIsCutAtTheLimit(): void {
		$long = str_repeat('é', (MatchedFileName::MAX_LENGTH + 20));

		$name = (new MatchedFileName())->nameIn(self: ['matchedFile' => $long]);

		$this->assertSame(expected: MatchedFileName::MAX_LENGTH, actual: mb_strlen((string) $name));
		$this->assertSame(expected: str_repeat('é', MatchedFileName::MAX_LENGTH), actual: $name);
	}//end testALongNameIsCutAtTheLimit()
}//end class
