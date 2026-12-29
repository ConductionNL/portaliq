<?php

/**
 * The year selection and the zip of a year's papers
 * (client-support-contract, scenario "The year in one download").
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\DocumentYearArchive;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZipArchive;

#[CoversClass(DocumentYearArchive::class)]
class DocumentYearArchiveTest extends TestCase {

	/**
	 * Only the rows dated in the year are picked, in row order.
	 *
	 * @return void
	 */
	public function testPicksTheRowsOfTheYear(): void {
		$rows = [
			['id' => 'a', 'invoiceDate' => '2026-01-14'],
			['id' => 'b', 'invoiceDate' => '2025-12-31'],
			['uuid' => 'c', 'invoiceDate' => '2026-12-01T09:00:00+01:00'],
			['@self' => ['id' => 'd'], 'invoiceDate' => '2026-06-30'],
			['id' => 'e', 'invoiceDate' => '2027-01-01'],
		];

		self::assertSame(['a', 'c', 'd'], (new DocumentYearArchive())->idsOfYear(rows: $rows, selection: ['dateField' => 'invoiceDate', 'year' => 2026]));
	}//end testPicksTheRowsOfTheYear()

	/**
	 * A row without an id or without a usable date is left out.
	 *
	 * @return void
	 */
	public function testLeavesOutRowsWithoutIdOrDate(): void {
		$rows = [
			['invoiceDate' => '2026-01-14'],
			['id' => 'b'],
			['id' => 'c', 'invoiceDate' => 'januari 2026'],
			['id' => 'd', 'invoiceDate' => 20260101],
			'not a row',
			['id' => 'f', 'invoiceDate' => '2026-03-03'],
		];

		self::assertSame(['f'], (new DocumentYearArchive())->idsOfYear(rows: $rows, selection: ['dateField' => 'invoiceDate', 'year' => 2026]));
	}//end testLeavesOutRowsWithoutIdOrDate()

	/**
	 * Seven files become one zip of seven entries with their content.
	 *
	 * @return void
	 */
	public function testPacksEveryFile(): void {
		$files = [];
		for ($i = 1; $i <= 7; $i++) {
			$files[] = ['name' => 'factuur-2026-' . $i . '.pdf', 'content' => 'pdf ' . $i];
		}

		$entries = $this->entriesOf(bytes: (new DocumentYearArchive())->build(files: $files));

		self::assertCount(7, $entries);
		self::assertSame('pdf 3', $entries['factuur-2026-3.pdf']);
	}//end testPacksEveryFile()

	/**
	 * A repeated name gets a number before its extension; a folder in a name is dropped.
	 *
	 * @return void
	 */
	public function testKeepsNamesApartAndFlat(): void {
		$entries = $this->entriesOf(
			bytes: (new DocumentYearArchive())->build(
				files: [
					['name' => 'factuur.pdf', 'content' => 'one'],
					['name' => 'factuur.pdf', 'content' => 'two'],
					['name' => '../../etc/factuur.pdf', 'content' => 'three'],
					['name' => '', 'content' => 'four'],
				]
			)
		);

		self::assertSame(
			['factuur.pdf' => 'one', 'factuur (2).pdf' => 'two', 'factuur (3).pdf' => 'three', 'document' => 'four'],
			$entries
		);
	}//end testKeepsNamesApartAndFlat()

	/**
	 * The zip's entries by name.
	 *
	 * @param string $bytes The zip.
	 *
	 * @return array<string, string>
	 */
	private function entriesOf(string $bytes): array {
		$path = (string)tempnam(sys_get_temp_dir(), 'pq-test-');
		file_put_contents($path, $bytes);
		$zip = new ZipArchive();
		self::assertTrue($zip->open($path));
		$entries = [];
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$name           = (string)$zip->getNameIndex($i);
			$entries[$name] = (string)$zip->getFromName($name);
		}

		$zip->close();
		unlink($path);

		return $entries;
	}//end entriesOf()
}//end class
