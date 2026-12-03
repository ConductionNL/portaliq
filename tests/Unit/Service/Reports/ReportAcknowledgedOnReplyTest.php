<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Reports;

use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCA\Portaliq\Service\Reports\ReportThreadService;
use OCP\Security\Bruteforce\IThrottler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The first message the reporter may read acknowledges the report, once (REQ-RWA-006).
 *
 * @spec openspec/specs/report-without-an-account/spec.md#requirement-the-reporter-sees-where-the-statutory-terms-stand-req-rwa-006
 */
#[CoversClass(ReportThreadService::class)]
class ReportAcknowledgedOnReplyTest extends TestCase {
	/**
	 * An unacknowledged report is acknowledged on its own portal's row, and the
	 * moment is decided on the row the write verified.
	 *
	 * @return void
	 */
	public function testAnUnacknowledgedReportIsAcknowledgedOnce(): void {
		$seen   = [];
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->once())->method('updateObject')->willReturnCallback(
			static function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, \Closure $data) use (&$seen): array {
				$seen = [$register, $schema, $scopeField, $subjectRef, $organisation, $id];
				// Another handler acknowledged it in between: nothing is written over it.
				self::assertSame([], $data(['acknowledgedAt' => '2026-12-03T09:00:00+00:00']));
				$fields = $data(['acknowledgedAt' => '']);
				self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string)$fields['acknowledgedAt']);
				return ['id' => $id] + $fields;
			}
		);

		$acknowledged = $this->threads(writer: $writer)->acknowledge(report: ['id' => 'report-1', 'portal' => 'gemeente-x', 'acknowledgedAt' => '']);

		$this->assertTrue($acknowledged);
		$this->assertSame(['portaliq', 'portalReport', 'portal', 'gemeente-x', '', 'report-1'], $seen);
	}//end testAnUnacknowledgedReportIsAcknowledgedOnce()

	/**
	 * An acknowledged report keeps its moment; a row without an id or portal writes nothing.
	 *
	 * @return void
	 */
	public function testAnAcknowledgedOrUnplacedReportWritesNothing(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('updateObject');
		$threads = $this->threads(writer: $writer);

		$this->assertTrue($threads->acknowledge(report: ['id' => 'report-1', 'portal' => 'gemeente-x', 'acknowledgedAt' => '2026-12-03T09:00:00+00:00']));
		$this->assertFalse($threads->acknowledge(report: ['id' => 'report-1']));
		$this->assertFalse($threads->acknowledge(report: ['portal' => 'gemeente-x']));
	}//end testAnAcknowledgedOrUnplacedReportWritesNothing()

	/**
	 * A refused write is not an acknowledgement.
	 *
	 * @return void
	 */
	public function testARefusedWriteIsNotAnAcknowledgement(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('updateObject')->willReturn(null);

		$this->assertFalse($this->threads(writer: $writer)->acknowledge(report: ['@self' => ['id' => 'report-1'], 'portal' => 'gemeente-x']));
	}//end testARefusedWriteIsNotAnAcknowledgement()

	/**
	 * A reply marked as the feedback records `feedbackAt` once, on the row the
	 * write verified; a report whose feedback is recorded keeps its moment.
	 *
	 * @return void
	 */
	public function testMarkedFeedbackIsRecordedOnce(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->once())->method('updateObject')->willReturnCallback(
			static function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, \Closure $data): array {
				self::assertSame(['portaliq', 'portalReport', 'portal', 'gemeente-x', 'report-1'], [$register, $schema, $scopeField, $subjectRef, $id]);
				self::assertSame([], $data(['feedbackAt' => '2026-12-03T09:00:00+00:00']));
				$fields = $data(['acknowledgedAt' => '2026-12-01T09:00:00+00:00', 'feedbackAt' => '']);
				self::assertSame(['feedbackAt'], array_keys($fields));
				self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string)$fields['feedbackAt']);
				return ['id' => $id] + $fields;
			}
		);
		$threads = $this->threads(writer: $writer);

		$this->assertTrue($threads->recordFeedback(report: ['id' => 'report-1', 'portal' => 'gemeente-x', 'feedbackAt' => '']));
		$this->assertTrue($threads->recordFeedback(report: ['id' => 'report-1', 'portal' => 'gemeente-x', 'feedbackAt' => '2026-12-03T09:00:00+00:00']));
	}//end testMarkedFeedbackIsRecordedOnce()

	/**
	 * The thread service over doubles.
	 *
	 * @param PortalObjectWriter $writer The writer.
	 *
	 * @return ReportThreadService
	 */
	private function threads(PortalObjectWriter $writer): ReportThreadService {
		return new ReportThreadService(
			$this->createMock(ScopedCollectionReaderInterface::class),
			$writer,
			$this->createMock(IThrottler::class)
		);
	}//end threads()
}//end class
