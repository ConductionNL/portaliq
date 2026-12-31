<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Contribution\PortalProviderLocator;
use OCA\Portaliq\Service\PortalCaseDocumentReader;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use OCA\Portaliq\Contribution\TimelineProviderMethod;

/**
 * The documents a case app publishes on one case, as its declared method
 * returns them (cases-documents-on-the-case, REQ-CDC-001). Only well-formed
 * entries are kept; a provider that fails gives none.
 *
 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-the-case-app-declares-which-documents-a-resident-may-see-req-cdc-001
 */
class PortalCaseDocumentReaderTest extends TestCase {

	/**
	 * A reader over a provider that answers `$entries`, or throws.
	 *
	 * @param mixed $entries What the method returns, or a Throwable to throw.
	 *
	 * @return PortalCaseDocumentReader
	 */
	private function reader(mixed $entries): PortalCaseDocumentReader {
		$provider = new class ($entries) {
			/**
			 * @param mixed $entries The answer.
			 */
			public function __construct(private mixed $entries) {
			}

			/**
			 * The documents on one case.
			 *
			 * @param string $caseId The case.
			 *
			 * @return mixed
			 */
			public function caseDocuments(string $caseId): mixed {
				if ($this->entries instanceof \Throwable) {
					throw $this->entries;
				}

				return ($caseId === 'case-1' ? $this->entries : []);
			}
		};
		$locator = $this->createMock(PortalProviderLocator::class);
		$locator->method('locate')->willReturnCallback(static fn (string $app): ?object => ($app === 'dossiq' ? $provider : null));

		return new PortalCaseDocumentReader(
			locator: $locator,
			logger: $this->createMock(LoggerInterface::class),
			timelineMethod: new TimelineProviderMethod(),
		);
	}//end reader()

	/**
	 * Well-formed entries come back as the app gave them.
	 *
	 * @return void
	 */
	public function testKeepsWellFormedEntries(): void {
		$decision = ['id' => 'doc-1', 'title' => 'Besluit', 'kind' => 'decision', 'date' => '2026-09-01', 'file' => ['register' => 'zaken', 'schema' => 'document', 'id' => 'd-1', 'fileId' => '71'], 'mimeType' => 'application/pdf', 'size' => 2048];
		$letter = ['id' => 'doc-2', 'title' => 'Ontvangstbevestiging', 'file' => ['register' => 'zaken', 'schema' => 'document', 'id' => 'd-2', 'fileId' => 72]];

		$entries = $this->reader([$decision, $letter])->entries(appId: 'dossiq', method: 'caseDocuments', caseId: 'case-1');

		$this->assertSame($decision, $entries[0]);
		$this->assertSame('document', $entries[1]['kind'], 'no kind is a document');
		$this->assertSame('', $entries[1]['date']);
		$this->assertSame('72', $entries[1]['file']['fileId']);
		$this->assertSame([], $this->reader([$decision])->entries(appId: 'other', method: 'caseDocuments', caseId: 'case-1'), 'no provider, no entries');
		$this->assertSame([], $this->reader([$decision])->entries(appId: 'dossiq', method: 'getContribution', caseId: 'case-1'), 'a contract method is never called');
	}//end testKeepsWellFormedEntries()

	/**
	 * Any kind but a decision is a document, and a file type or size of the
	 * wrong type stays behind; the keys keep their order.
	 *
	 * @return void
	 */
	public function testTheKindAndTheFileFactsAreAsRecorded(): void {
		$file    = ['register' => 'zaken', 'schema' => 'document', 'id' => 'd-1', 'fileId' => '71'];
		$entries = $this->reader([
			['size' => 10, 'mimeType' => 'text/plain', 'file' => $file, 'kind' => 'letter', 'title' => 'Brief', 'id' => 'a', 'date' => '2026-01-02'],
			['id' => 'b', 'title' => 'Besluit', 'kind' => 'Decision', 'file' => $file, 'mimeType' => 7, 'size' => '10'],
		])->entries(appId: 'dossiq', method: 'caseDocuments', caseId: 'case-1');

		$this->assertSame(
			[
				['id' => 'a', 'title' => 'Brief', 'kind' => 'document', 'date' => '2026-01-02', 'file' => $file, 'mimeType' => 'text/plain', 'size' => 10],
				['id' => 'b', 'title' => 'Besluit', 'kind' => 'document', 'date' => '', 'file' => $file],
			],
			$entries
		);
	}//end testTheKindAndTheFileFactsAreAsRecorded()

	/**
	 * An entry without an id, a title or a complete file reference is dropped.
	 *
	 * @return void
	 */
	public function testDropsAnEntryWithoutFile(): void {
		$file = ['register' => 'zaken', 'schema' => 'document', 'id' => 'd-1', 'fileId' => '71'];
		$entries = $this->reader([
			['id' => 'a', 'title' => 'Zonder bestand'],
			['id' => 'b', 'title' => 'Half bestand', 'file' => ['register' => 'zaken', 'id' => 'd-1']],
			['title' => 'Zonder id', 'file' => $file],
			['id' => 'c', 'file' => $file],
			'geen entry',
			['id' => 'd', 'title' => 'Goed', 'file' => $file],
		])->entries(appId: 'dossiq', method: 'caseDocuments', caseId: 'case-1');

		$this->assertSame(['d'], array_column($entries, 'id'));
	}//end testDropsAnEntryWithoutFile()

	/**
	 * The site's extras travel on: the provider's own line, the new mark and a
	 * status pill; a value of the wrong type stays behind.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-entry-may-carry-its-own-line-a-new-mark-a-status-and-its-group
	 *
	 * @return void
	 */
	public function testKeepsTheLineTheNewMarkAndTheStatus(): void {
		$file = ['register' => 'learniq', 'schema' => 'report-card', 'id' => 'rc-1', 'fileId' => '9'];
		$kept    = ['id' => 'a', 'title' => 'Rapport 1', 'file' => $file, 'meta' => ' Groep 6 ', 'isNew' => true, 'status' => 'Ondertekend'];
		$dropped = ['id' => 'b', 'title' => 'Rapport 2', 'file' => $file, 'meta' => ['x'], 'isNew' => 'yes', 'status' => str_repeat('x', 201)];
		$entries = $this->reader([
			$kept + ['statusTone' => 'success', 'group' => 'Rapporten', 'secret' => 'x'],
			$dropped + ['group' => ['Rapporten']],
		])->entries(appId: 'dossiq', method: 'caseDocuments', caseId: 'case-1');

		$this->assertSame(
			expected: ['meta' => 'Groep 6', 'status' => 'Ondertekend', 'statusTone' => 'success', 'group' => 'Rapporten', 'isNew' => true],
			actual: array_diff_key($entries[0], array_flip(['id', 'title', 'kind', 'date', 'file']))
		);
		$this->assertSame(['id', 'title', 'kind', 'date', 'file'], array_keys($entries[1]));
	}//end testKeepsTheLineTheNewMarkAndTheStatus()

	/**
	 * A provider that throws or answers something else gives no entries.
	 *
	 * @return void
	 */
	public function testAFailingProviderGivesNoEntries(): void {
		$this->assertSame([], $this->reader(new RuntimeException('down'))->entries(appId: 'dossiq', method: 'caseDocuments', caseId: 'case-1'));
		$this->assertSame([], $this->reader('niet een lijst')->entries(appId: 'dossiq', method: 'caseDocuments', caseId: 'case-1'));
	}//end testAFailingProviderGivesNoEntries()

	/**
	 * An entry the provider marks `public: false` keeps the mark; a public one carries none.
	 *
	 * @return void
	 */
	public function testAnInternalEntryKeepsItsMark(): void {
		$file     = ['register' => 'zaken', 'schema' => 'document', 'id' => 'd-1', 'fileId' => '71'];
		$internal = ['id' => 'a', 'title' => 'Note', 'kind' => 'document', 'date' => '', 'file' => $file, 'public' => false];
		$public   = ['id' => 'b', 'title' => 'Letter', 'kind' => 'document', 'date' => '', 'file' => $file, 'public' => true];

		$entries = $this->reader([$internal, $public])->entries(appId: 'dossiq', method: 'caseDocuments', caseId: 'case-1');

		$this->assertSame($internal, $entries[0]);
		$this->assertArrayNotHasKey('public', $entries[1]);
	}//end testAnInternalEntryKeepsItsMark()
}
