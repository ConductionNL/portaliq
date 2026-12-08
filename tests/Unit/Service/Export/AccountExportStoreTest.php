<?php

/**
 * Unit tests for AccountExportStore and AccountExportArchive
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Export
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
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Export;

use OCA\Portaliq\Service\Export\AccountExportArchive;
use OCA\Portaliq\Service\Export\AccountExportStore;
use OCP\Files\IAppData;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFile;
use OCP\Files\SimpleFS\ISimpleFolder;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/**
 * The zip holds one file per collection and an index; the store hands a zip
 * once, to its own subject, within seven days, and remembers the last ask.
 *
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */
class AccountExportStoreTest extends TestCase {

	/**
	 * The files of the fake app data folder, by name.
	 *
	 * @var array<string, string>
	 */
	private array $files = [];

	/**
	 * The store on an in-memory folder.
	 *
	 * @param bool $absent Whether the folder does not exist yet, so it is made.
	 *
	 * @return AccountExportStore
	 */
	private function store(bool $absent=false): AccountExportStore {
		$folder  = $this->createMock(originalClassName: ISimpleFolder::class);
		$fileOf  = function (string $name): ISimpleFile {
			$file = $this->createMock(originalClassName: ISimpleFile::class);
			$file->method('getName')->willReturn($name);
			$file->method('getContent')->willReturnCallback(fn (): string => $this->files[$name]);
			$file->method('putContent')->willReturnCallback(function ($data) use ($name): void {
				$this->files[$name] = (string)$data;
			});
			$file->method('delete')->willReturnCallback(function () use ($name): void {
				unset($this->files[$name]);
			});
			return $file;
		};
		$folder->method('getFile')->willReturnCallback(function (string $name) use ($fileOf): ISimpleFile {
			if (array_key_exists($name, $this->files) === false) {
				throw new NotFoundException($name);
			}
			return $fileOf($name);
		});
		$folder->method('newFile')->willReturnCallback(function (string $name, $content = null) use ($fileOf): ISimpleFile {
			$this->files[$name] = (string)$content;
			return $fileOf($name);
		});
		$folder->method('getDirectoryListing')->willReturnCallback(fn (): array => array_map($fileOf, array_keys($this->files)));

		$appData = $this->createMock(originalClassName: IAppData::class);
		if ($absent === true) {
			$appData->expects($this->once())->method('getFolder')->with(AccountExportStore::FOLDER)->willThrowException(new NotFoundException(AccountExportStore::FOLDER));
			$appData->expects($this->once())->method('newFolder')->with(AccountExportStore::FOLDER)->willReturn($folder);
		} else {
			$appData->method('getFolder')->willReturn($folder);
		}

		return new AccountExportStore(appData: $appData);
	}//end store()

	/**
	 * Once, to its own subject, never after seven days.
	 *
	 * @return void
	 */
	public function testAZipGoesOnceToItsOwnSubjectWithinSevenDays(): void {
		$store = $this->store();
		$token = $store->put(subjectRef: 'wilma', zip: 'ZIP', now: 1000);
		$this->assertMatchesRegularExpression(pattern: '/^[a-f0-9]{48}$/', string: $token);
		$this->assertStringNotContainsString(needle: 'wilma', haystack: implode(' ', array_merge(array_keys($this->files), $this->files)));

		$this->assertNull(actual: $store->take(subjectRef: 'someone-else', token: $token, now: 1001), message: 'a foreign session gets nothing');
		$this->assertNull(actual: $store->take(subjectRef: 'wilma', token: '../' . $token, now: 1001));
		$this->assertSame(expected: 'ZIP', actual: $store->take(subjectRef: 'wilma', token: $token, now: 1001));
		$this->assertNull(actual: $store->take(subjectRef: 'wilma', token: $token, now: 1002), message: 'used once');
		$this->assertSame(expected: [], actual: $this->files);

		$late = $store->put(subjectRef: 'wilma', zip: 'ZIP', now: 1000);
		$this->assertNull(actual: $store->take(subjectRef: 'wilma', token: $late, now: (1000 + AccountExportStore::TTL)), message: 'expired');
		$this->assertSame(expected: [], actual: $this->files, message: 'an expired zip is removed when asked for');
	}//end testAZipGoesOnceToItsOwnSubjectWithinSevenDays()

	/**
	 * An expired zip nobody took is removed on the next put.
	 *
	 * @return void
	 */
	public function testAnExpiredZipIsPurgedOnTheNextPut(): void {
		$store = $this->store();
		$old   = $store->put(subjectRef: 'wilma', zip: 'OLD', now: 1000);
		$store->put(subjectRef: 'jan', zip: 'NEW', now: (1001 + AccountExportStore::TTL));
		$this->assertArrayNotHasKey(key: $old . '.zip', array: $this->files);
		$this->assertCount(expectedCount: 2, haystack: $this->files);
	}//end testAnExpiredZipIsPurgedOnTheNextPut()

	/**
	 * A zip whose link still works survives the purge, and an expired
	 * record whose zip is already gone is removed without complaint.
	 *
	 * @return void
	 */
	public function testALiveZipSurvivesThePurgeAndAMissingZipIsNoError(): void {
		$store = $this->store();
		$live  = $store->put(subjectRef: 'wilma', zip: 'LIVE', now: 1000);
		$this->files['orphan.json'] = (string)json_encode(['subject' => 'x', 'expires' => 500]);

		$store->put(subjectRef: 'jan', zip: 'NEW', now: 1001);

		$this->assertSame(expected: 'LIVE', actual: $this->files[$live . '.zip']);
		$this->assertArrayHasKey(key: $live . '.json', array: $this->files);
		$this->assertArrayNotHasKey(key: 'orphan.json', array: $this->files);
		$this->assertCount(expectedCount: 4, haystack: $this->files);
	}//end testALiveZipSurvivesThePurgeAndAMissingZipIsNoError()

	/**
	 * Without the folder yet, it is made on first use.
	 *
	 * @return void
	 */
	public function testAnAbsentFolderIsMade(): void {
		$token = $this->store(absent: true)->put(subjectRef: 'wilma', zip: 'ZIP', now: 1000);

		$this->assertSame(expected: 'ZIP', actual: $this->files[$token . '.zip']);
	}//end testAnAbsentFolderIsMade()

	/**
	 * A part whose app or collection has no safe letters gets the fallback name.
	 *
	 * @return void
	 */
	public function testANameWithoutSafeLettersFallsBack(): void {
		$bytes = (new AccountExportArchive())->build(
			parts: [['app' => '../', 'collection' => '***', 'title' => 'Iets', 'rows' => []]],
			generatedAt: '2026-12-05T19:00:00+00:00'
		);

		$path = (string)tempnam(sys_get_temp_dir(), 'pq-test-');
		file_put_contents($path, $bytes);
		$zip = new ZipArchive();
		$this->assertTrue(condition: $zip->open($path));
		$index = json_decode((string)$zip->getFromName('index.json'), true);
		$zip->close();
		unlink($path);

		$this->assertSame(expected: ['app/collection.json'], actual: array_column($index['files'], 'file'));
	}//end testANameWithoutSafeLettersFallsBack()

	/**
	 * The last ask counts for an hour.
	 *
	 * @return void
	 */
	public function testAnAskCountsForAnHour(): void {
		$store = $this->store();
		$this->assertFalse(condition: $store->askedRecently(subjectRef: 'wilma', now: 5000));
		$store->markAsked(subjectRef: 'wilma', now: 5000);
		$store->markAsked(subjectRef: 'wilma', now: 5000);
		$this->assertTrue(condition: $store->askedRecently(subjectRef: 'wilma', now: (5000 + AccountExportStore::PAUSE - 1)));
		$this->assertFalse(condition: $store->askedRecently(subjectRef: 'wilma', now: (5000 + AccountExportStore::PAUSE)));
		$this->assertFalse(condition: $store->askedRecently(subjectRef: 'jan', now: 5001));
	}//end testAnAskCountsForAnHour()

	/**
	 * One JSON file per collection, safe and unique names, and an index.
	 *
	 * @return void
	 */
	public function testTheZipHoldsAFilePerCollectionAndAnIndex(): void {
		$bytes = (new AccountExportArchive())->build(
			parts: [
				['app' => 'shillinq', 'collection' => 'myInvoices', 'title' => 'Facturen', 'rows' => [['number' => 'VF-2026-0288']]],
				['app' => 'shillinq', 'collection' => 'myInvoices', 'title' => 'Facturen (2)', 'rows' => []],
				['app' => '../planninq', 'collection' => 'my jobs', 'title' => 'Klussen', 'rows' => ['a' => ['id' => 1]]],
			],
			generatedAt: '2026-12-05T19:00:00+00:00'
		);

		$path = (string)tempnam(sys_get_temp_dir(), 'pq-test-');
		file_put_contents($path, $bytes);
		$zip = new ZipArchive();
		$this->assertTrue(condition: $zip->open($path));
		$index = json_decode((string)$zip->getFromName('index.json'), true);
		$this->assertSame(expected: '2026-12-05T19:00:00+00:00', actual: $index['generatedAt']);
		$this->assertSame(
			expected: ['shillinq/myInvoices.json', 'shillinq/myInvoices-2.json', 'planninq/my-jobs.json'],
			actual: array_column($index['files'], 'file')
		);
		$this->assertSame(expected: [1, 0, 1], actual: array_column($index['files'], 'count'));
		$this->assertSame(expected: [['number' => 'VF-2026-0288']], actual: json_decode((string)$zip->getFromName('shillinq/myInvoices.json'), true));
		$this->assertSame(expected: [['id' => 1]], actual: json_decode((string)$zip->getFromName('planninq/my-jobs.json'), true));
		$zip->close();
		unlink($path);
	}//end testTheZipHoldsAFilePerCollectionAndAnIndex()
}//end class
