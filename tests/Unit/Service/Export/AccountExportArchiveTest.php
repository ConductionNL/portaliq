<?php

/**
 * Unit tests for AccountExportArchive's temporary-file failures.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Export;

use OCA\Portaliq\Service\Export\AccountExportArchive;
use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Without a temporary file, or with one the zip library cannot open, the export
 * is refused by name instead of producing an empty or broken archive.
 *
 * @covers \OCA\Portaliq\Service\Export\AccountExportArchive
 */
class AccountExportArchiveTest extends TestCase {

	/**
	 * A folder that stands in for the temporary file.
	 *
	 * @var string
	 */
	private string $folder = '';

	/**
	 * Clear the function answers and the folder.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		FunctionShadow::reset();
		if ($this->folder !== '' && is_dir($this->folder) === true) {
			rmdir($this->folder);
		}

		parent::tearDown();
	}//end tearDown()

	/**
	 * No temporary file: the export is refused.
	 *
	 * @return void
	 */
	public function testNoTemporaryFileRefusesTheExport(): void {
		FunctionShadow::answer('tempnam', static fn (string $directory, string $prefix): mixed => false);

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('No temporary file for the export');
		(new AccountExportArchive())->build([], '2026-12-11T00:00:00Z');
	}//end testNoTemporaryFileRefusesTheExport()

	/**
	 * A temporary path the zip library cannot open is refused, and left in place (it is not a file).
	 *
	 * @return void
	 */
	public function testAZipThatCannotBeOpenedRefusesTheExport(): void {
		$this->folder = sys_get_temp_dir() . '/pq-export-dir-' . bin2hex(random_bytes(4));
		mkdir($this->folder);
		$folder = $this->folder;
		FunctionShadow::answer('tempnam', static fn (string $directory, string $prefix): string => $folder);

		try {
			(new AccountExportArchive())->build([], '2026-12-11T00:00:00Z');
			$this->fail('The export should be refused.');
		} catch (RuntimeException $refusal) {
			$this->assertSame('The export zip cannot be opened', $refusal->getMessage());
		}

		$this->assertDirectoryExists($folder);
	}//end testAZipThatCannotBeOpenedRefusesTheExport()
}//end class
