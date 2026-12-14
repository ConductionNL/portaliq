<?php

/**
 * DocumentFolders: counts per folder and newest-first contents.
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

use OCA\Portaliq\Service\DocumentFolders;
use PHPUnit\Framework\TestCase;

/**
 * The document folders.
 */
class DocumentFoldersTest extends TestCase {
	/**
	 * Documents for the tests.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function documents(): array {
		return [
			['id' => 'a', 'folder' => 'invoices', 'date' => '2026-10-01'],
			['id' => 'b', 'folder' => 'invoices', 'date' => '2026-12-01'],
			['id' => 'c', 'folder' => 'contracts', 'date' => '2026-01-15'],
			['id' => 'd', 'folder' => 'invoices', 'date' => '2026-11-01'],
			['id' => 'e', 'folder' => 'unknown', 'date' => '2026-05-01'],
		];
	}//end documents()

	/**
	 * Counts per folder; unknown folders count only in all.
	 *
	 * @return void
	 */
	public function testCounts(): void {
		$counts = (new DocumentFolders())->counts($this->documents());
		$this->assertSame(5, $counts['all']);
		$this->assertSame(3, $counts['invoices']);
		$this->assertSame(1, $counts['contracts']);
		$this->assertSame(0, $counts['privacy']);
	}//end testCounts()

	/**
	 * One folder lists newest first.
	 *
	 * @return void
	 */
	public function testFolderNewestFirst(): void {
		$ids = array_column((new DocumentFolders())->inFolder($this->documents(), 'invoices'), 'id');
		$this->assertSame(['b', 'd', 'a'], $ids);
	}//end testFolderNewestFirst()

	/**
	 * The all folder lists every document.
	 *
	 * @return void
	 */
	public function testAllFolder(): void {
		$this->assertCount(5, (new DocumentFolders())->inFolder($this->documents(), DocumentFolders::ALL));
	}//end testAllFolder()
}//end class
