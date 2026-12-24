<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\PortalFileReaderInterface;
use OCA\Portaliq\Service\CollectionDocumentsZip;
use OCP\Files\File;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/**
 * The many-row zip: names, bounds, rows without files.
 */
class CollectionDocumentsZipTest extends TestCase {

	/**
	 * A reader that knows files by fileId.
	 *
	 * @param array<string, array{name: string, content: string, size?: int}> $known The files.
	 *
	 * @return PortalFileReaderInterface
	 */
	private function reader(array $known): PortalFileReaderInterface {
		$reader = $this->createMock(PortalFileReaderInterface::class);
		$reader->method('fileOf')->willReturnCallback(
			function (array $where) use ($known): ?File {
				$fileId = (string) ($where['fileId'] ?? '');
				if (isset($known[$fileId]) === false) {
					return null;
				}

				$file = $this->createMock(File::class);
				$file->method('getName')->willReturn($known[$fileId]['name']);
				$file->method('getContent')->willReturn($known[$fileId]['content']);
				$file->method('getSize')->willReturn($known[$fileId]['size'] ?? strlen($known[$fileId]['content']));
				return $file;
			}
		);
		return $reader;
	}//end reader()

	/**
	 * An entry pointing at a file id.
	 *
	 * @param string $title  The entry title.
	 * @param string $fileId The file id.
	 *
	 * @return array<string, mixed>
	 */
	private function entry(string $title, string $fileId): array {
		return ['title' => $title, 'file' => ['register' => 'r', 'schema' => 's', 'id' => 'o', 'fileId' => $fileId]];
	}//end entry()

	/**
	 * Every file lands once, named after its row and entry; a taken name gets a number.
	 *
	 * @return void
	 */
	public function testPacksEveryFileNamedAfterItsRow(): void {
		$zip  = new CollectionDocumentsZip(files: $this->reader(['1' => ['name' => 'a.pdf', 'content' => 'A'], '2' => ['name' => 'b.pdf', 'content' => 'B'], '3' => ['name' => 'c.pdf', 'content' => 'C']]));
		$path = $zip->pack(
			rows: [
				['title' => 'F-2026-001', 'entries' => [$this->entry('Factuur', '1'), $this->entry('Factuur', '2'), $this->entry('Weg', 'missing')]],
				['title' => 'F-2026/002', 'entries' => [$this->entry('Factuur', '3')]],
			]
		);
		$archive = new ZipArchive();
		$this->assertTrue($archive->open($path));
		$names = [];
		for ($i = 0; $i < $archive->numFiles; $i++) {
			$names[] = $archive->getNameIndex($i);
		}

		$this->assertSame(['F-2026-001 - Factuur.pdf', 'F-2026-001 - Factuur (2).pdf', 'F-2026-002 - Factuur.pdf'], $names);
		$this->assertSame('B', $archive->getFromName('F-2026-001 - Factuur (2).pdf'));
		$archive->close();
		unlink($path);
	}//end testPacksEveryFileNamedAfterItsRow()

	/**
	 * Too many rows or bytes answers TOO_LARGE; rows without files answer ''.
	 *
	 * @return void
	 */
	public function testBoundsAndEmptyRows(): void {
		$big = new CollectionDocumentsZip(files: $this->reader(['1' => ['name' => 'a.pdf', 'content' => 'A', 'size' => CollectionDocumentsZip::MAX_BYTES + 1]]));
		$this->assertSame(CollectionDocumentsZip::TOO_LARGE, $big->pack(rows: [['entries' => [$this->entry('x', '1')]]]));
		$rows = array_fill(0, CollectionDocumentsZip::MAX_ROWS + 1, ['entries' => []]);
		$this->assertSame(CollectionDocumentsZip::TOO_LARGE, $big->pack(rows: $rows));
		$this->assertSame('', $big->pack(rows: [['entries' => [$this->entry('x', 'missing')]]]));
	}//end testBoundsAndEmptyRows()

	/**
	 * Without titles the file's own name is used, an empty name reads 'document', no extension stays bare, an entry without a file is skipped.
	 *
	 * @return void
	 */
	public function testNamesWithoutTitlesOrExtensions(): void {
		$zip  = new CollectionDocumentsZip(files: $this->reader(['1' => ['name' => 'factuur.pdf', 'content' => 'A'], '2' => ['name' => '.pdf', 'content' => 'B'], '3' => ['name' => 'leesmij', 'content' => 'C']]));
		$path = $zip->pack(rows: [['entries' => [$this->entry('', '1'), $this->entry('', '2'), $this->entry('', '3'), ['title' => 'no file']]]]);
		$archive = new ZipArchive();
		$this->assertTrue($archive->open($path));
		$names = [];
		for ($i = 0; $i < $archive->numFiles; $i++) {
			$names[] = $archive->getNameIndex($i);
		}

		$archive->close();
		unlink($path);
		$this->assertSame(['factuur.pdf', 'document.pdf', 'leesmij'], $names);
	}//end testNamesWithoutTitlesOrExtensions()
}//end class
