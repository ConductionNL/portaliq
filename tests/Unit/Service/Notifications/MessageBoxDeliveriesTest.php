<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Notifications;

use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCA\Portaliq\Service\Notifications\MessageBoxDeliveries;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use PHPUnit\Framework\TestCase;

/**
 * The message box deliveries on inbox rows when the resident, their account
 * or the row's own provenance is missing.
 *
 * @spec openspec/specs/portal-message-box-channel/spec.md#requirement-the-resident-sees-only-a-real-delivery-req-mbc-004
 */
class MessageBoxDeliveriesTest extends TestCase {

	/**
	 * Deliveries over a reader and an organisation that offers the message box.
	 *
	 * @param ScopedCollectionReaderInterface $reader The reader.
	 *
	 * @return MessageBoxDeliveries
	 */
	private function deliveries(ScopedCollectionReaderInterface $reader): MessageBoxDeliveries {
		$offered = $this->createMock(PortalOrganisationConfigService::class);
		$offered->method('messageBox')->willReturn(['sourceId' => 'src', 'label' => 'Berichtenbox']);

		return new MessageBoxDeliveries(reader: $reader, orgConfig: $offered);
	}//end deliveries()

	/**
	 * Without a subject reference nothing is read and no row shows a delivery.
	 *
	 * @return void
	 */
	public function testNoSubjectReadsNothing(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->never())->method('readCollection');

		$rows = $this->deliveries($reader)->annotate(['subjectRef' => '', 'organisation' => 'org'], [['id' => 'm1', '_source' => ['appId' => 'a', 'collection' => 'c']]]);

		$this->assertSame([], $rows[0]['_deliveries']);
	}//end testNoSubjectReadsNothing()

	/**
	 * A resident without a portal account has no log to read.
	 *
	 * @return void
	 */
	public function testNoAccountReadsNoLog(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->once())->method('readCollection')
			->with('portaliq', 'portalAccount', 'subjectRef', 'res-1', 'org', 2)
			->willReturn([]);

		$rows = $this->deliveries($reader)->annotate(['subjectRef' => 'res-1', 'organisation' => 'org'], [['id' => 'm1', '_source' => ['appId' => 'a', 'collection' => 'c']]]);

		$this->assertSame([], $rows[0]['_deliveries']);
	}//end testNoAccountReadsNoLog()

	/**
	 * A row without provenance answers no key; a malformed `@self` still
	 * leaves the row's own id to match on.
	 *
	 * @return void
	 */
	public function testMalformedProvenanceAndSelf(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			static fn (string $register, string $schema): array => ($schema === 'portalAccount'
				? [['id' => 'acc-1', '@self' => 'not-an-array']]
				: [['channel' => 'messageBox', 'status' => 'delivered', 'recordLink' => ['app' => 'a', 'collection' => 'c', 'id' => 'm1'], 'lastAttemptAt' => '2026-10-01T10:00:00+00:00']])
		);

		$rows = $this->deliveries($reader)->annotate(
			['subjectRef' => 'res-1', 'organisation' => 'org'],
			[['id' => 'm1', '_source' => 'portaliq'], ['id' => 'm1', '@self' => 'x', '_source' => ['appId' => 'a', 'collection' => 'c']]]
		);

		$this->assertSame([], $rows[0]['_deliveries']);
		$this->assertSame([['channel' => 'messageBox', 'label' => 'Berichtenbox', 'at' => '2026-10-01T10:00:00+00:00']], $rows[1]['_deliveries']);
	}//end testMalformedProvenanceAndSelf()
}//end class
