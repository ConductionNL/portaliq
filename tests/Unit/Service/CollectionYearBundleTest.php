<?php

/**
 * A year's papers of the visitor's own collection as one zip
 * (client-support-contract, scenario "The year in one download").
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\PortalAuditHookInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Service\CollectionYearBundle;
use OCA\Portaliq\Service\DocumentYearArchive;
use OCA\Portaliq\Service\PortalCaseDocumentReader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ZipArchive;

#[CoversClass(CollectionYearBundle::class)]
#[UsesClass(DocumentYearArchive::class)]
class CollectionYearBundleTest extends TestCase {

	/**
	 * The visitor of the client portal.
	 */
	private const SUBJECT = ['subjectRef' => 'sanne', 'organisation' => 'noorderwaard', 'audience' => 'client'];

	/**
	 * The scoped collection read.
	 *
	 * @var PortalObjectReaderInterface&MockObject
	 */
	private PortalObjectReaderInterface $reader;

	/**
	 * The documents provider.
	 *
	 * @var PortalCaseDocumentReader&MockObject
	 */
	private PortalCaseDocumentReader $published;

	/**
	 * The file reader.
	 *
	 * @var PortalFileReaderInterface&MockObject
	 */
	private PortalFileReaderInterface $files;

	/**
	 * The audit hook.
	 *
	 * @var PortalAuditHookInterface&MockObject
	 */
	private PortalAuditHookInterface $audit;

	/**
	 * Fresh doubles per test.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->reader    = $this->createMock(PortalObjectReaderInterface::class);
		$this->published = $this->createMock(PortalCaseDocumentReader::class);
		$this->files     = $this->createMock(PortalFileReaderInterface::class);
		$this->audit     = $this->createMock(PortalAuditHookInterface::class);
	}//end setUp()

	/**
	 * Seven invoices of 2026 and one of 2025: the zip holds the seven pdfs, each object is audited.
	 *
	 * @return void
	 */
	public function testPacksTheYearsPdfs(): void {
		$rows = [['id' => 'old', 'invoiceDate' => '2025-12-02']];
		for ($i = 1; $i <= 7; $i++) {
			$rows[] = ['id' => 'inv-' . $i, 'invoiceDate' => '2026-0' . $i . '-15'];
		}

		$this->reader->expects(self::once())->method('readCollection')
			->with(
				self::anything(),
				self::anything(),
				'clientId',
				'sanne',
				'noorderwaard',
				500,
				'clientId',
				'shillinq'
			)
			->willReturn($rows);
		$this->published->method('entries')->willReturnCallback(
			static fn (string $appId, string $method, string $caseId): array => [
				['id' => 'p', 'mimeType' => 'application/pdf', 'file' => ['register' => 'r', 'schema' => 's', 'id' => $caseId, 'fileId' => 'pdf']],
				['id' => 'u', 'mimeType' => 'application/xml', 'file' => ['register' => 'r', 'schema' => 's', 'id' => $caseId, 'fileId' => 'ubl']],
			]
		);
		$this->files->method('readFile')->willReturnCallback(
			static fn (array $file): array => ['name' => $file['id'] . '.' . $file['fileId'], 'content' => 'bytes of ' . $file['id']]
		);
		$this->audit->expects(self::exactly(7))->method('download');

		$zip = $this->bundle()->build(ask: ['subject' => self::SUBJECT, 'app' => 'shillinq', 'collection' => $this->collection(), 'register' => 'r', 'schema' => 's', 'year' => 2026]);

		$names = $this->namesOf(bytes: (string)$zip);
		self::assertCount(7, $names);
		self::assertContains('inv-3.pdf', $names);
		self::assertNotContains('old.pdf', $names);
	}//end testPacksTheYearsPdfs()

	/**
	 * A collection without a year declaration, or with a per-paper check, offers no bundle.
	 *
	 * @return void
	 */
	public function testNoBundleWithoutYearOrWithPerPaperCheck(): void {
		$this->reader->expects(self::never())->method('readCollection');
		$bundle = $this->bundle();

		$noYear = $this->collection();
		unset($noYear['documents']['year']);
		$opened = $this->collection();
		$opened['documents']['opened'] = 'mayOpen';
		$terms = $this->collection();
		$terms['documents']['terms'] = 'termsOf';

		foreach ([$noYear, $opened, $terms, ['scopeField' => 'clientId']] as $collection) {
			self::assertNull($bundle->build(ask: ['subject' => self::SUBJECT, 'app' => 'shillinq', 'collection' => $collection, 'register' => 'r', 'schema' => 's', 'year' => 2026]));
		}
	}//end testNoBundleWithoutYearOrWithPerPaperCheck()

	/**
	 * A year without files gives no zip, and nothing is audited.
	 *
	 * @return void
	 */
	public function testNoBundleForAYearWithoutFiles(): void {
		$this->reader->method('readCollection')->willReturn([['id' => 'inv-1', 'invoiceDate' => '2026-02-01']]);
		$this->published->method('entries')->willReturn([['id' => 'p', 'mimeType' => 'application/pdf', 'file' => ['register' => 'r', 'schema' => 's', 'id' => 'inv-1', 'fileId' => 'x']]]);
		$this->files->method('readFile')->willReturn(null);
		$this->audit->expects(self::never())->method('download');

		self::assertNull($this->bundle()->build(ask: ['subject' => self::SUBJECT, 'app' => 'shillinq', 'collection' => $this->collection(), 'register' => 'r', 'schema' => 's', 'year' => 2026]));
	}//end testNoBundleForAYearWithoutFiles()

	/**
	 * The service under test.
	 *
	 * @return CollectionYearBundle
	 */
	private function bundle(): CollectionYearBundle {
		return new CollectionYearBundle(
			reader: $this->reader,
			published: $this->published,
			files: $this->files,
			audit: $this->audit,
			archive: new DocumentYearArchive()
		);
	}//end bundle()

	/**
	 * An invoices collection that offers a year bundle.
	 *
	 * @return array<string, mixed>
	 */
	private function collection(): array {
		return [
			'scopeField' => 'clientId',
			'scopeClaim' => 'clientId',
			'documents'  => ['provider' => 'invoiceDocuments', 'year' => ['dateField' => 'invoiceDate']],
		];
	}//end collection()

	/**
	 * The entry names of a zip.
	 *
	 * @param string $bytes The zip.
	 *
	 * @return array<int, string>
	 */
	private function namesOf(string $bytes): array {
		$path = (string)tempnam(sys_get_temp_dir(), 'pq-test-');
		file_put_contents($path, $bytes);
		$zip = new ZipArchive();
		self::assertTrue($zip->open($path));
		$names = [];
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$names[] = (string)$zip->getNameIndex($i);
		}

		$zip->close();
		unlink($path);

		return $names;
	}//end namesOf()
}//end class
