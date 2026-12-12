<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Notifications;

use OCA\Portaliq\Contribution\TimelineProviderMethod;
use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Service\Notifications\MessageBoxRecipient;
use OCA\Portaliq\Service\Notifications\MessageBoxSender;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCP\EventDispatcher\IEventDispatcher;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * The message box sender's early exits: an incomplete job sends and records
 * nothing, an unreadable message is skipped with a warning, and a failed
 * attempt log is warned about.
 *
 * @spec openspec/specs/portal-message-box-channel/spec.md#requirement-portaliq-asks-integriq-to-send-and-records-the-answer-req-mbc-003
 */
#[CoversClass(MessageBoxSender::class)]
#[UsesClass(MessageBoxRecipient::class)]
#[UsesClass(TimelineProviderMethod::class)]
class MessageBoxSenderTest extends TestCase {

	/**
	 * A complete job.
	 *
	 * @var array<string, mixed>
	 */
	private const ARGUMENT = [
		'subjectRef' => 's1',
		'organisation' => 'org-1',
		'ruleKey' => 'message.created',
		'recipientProvider' => 'recipientOf',
		'record' => ['app' => 'dossiq', 'collection' => 'berichten', 'id' => 'b1'],
		'source' => ['register' => 'zaken', 'schema' => 'bericht'],
	];

	/**
	 * The reader's account lookups.
	 *
	 * @var int
	 */
	private int $accountReads = 0;


	/**
	 * A job without a subject never reads the account store.
	 *
	 * @return void
	 */
	public function testAJobWithoutASubjectDoesNothing(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('createObject');

		$this->sender(writer: $writer)->send(['subjectRef' => ''] + self::ARGUMENT);

		$this->assertSame(0, $this->accountReads);
	}//end testAJobWithoutASubjectDoesNothing()


	/**
	 * A job whose record is not a reference does nothing.
	 *
	 * @return void
	 */
	public function testAJobWithoutARecordDoesNothing(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('createObject');
		$reader = $this->reader();
		$reader->expects($this->never())->method('readObject');

		$this->sender(writer: $writer, reader: $reader)->send(['record' => 'b1'] + self::ARGUMENT);
	}//end testAJobWithoutARecordDoesNothing()


	/**
	 * A job without a source is skipped with a warning naming the record.
	 *
	 * @return void
	 */
	public function testAJobWithoutASourceIsSkippedWithAWarning(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('createObject');
		$reader = $this->reader();
		$reader->expects($this->never())->method('readObject');
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with(
			'Portaliq: message box send skipped, the message could not be read',
			['app' => 'dossiq', 'collection' => 'berichten']
		);

		$this->sender(writer: $writer, reader: $reader, logger: $logger)->send(['source' => null] + self::ARGUMENT);
	}//end testAJobWithoutASourceIsSkippedWithAWarning()


	/**
	 * A refused attempt whose row is not written is warned about.
	 *
	 * @return void
	 */
	public function testAnUnloggedAttemptIsWarnedAbout(): void {
		$reader = $this->reader();
		$reader->method('readObject')->willReturn(['subject' => 'Besluit', 'body' => '  ']);
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->once())->method('createObject')
			->with(
				'portaliq',
				'portalNotification',
				'accountRef',
				'account-1',
				'org-1',
				$this->callback(static fn (array $data): bool => $data['status'] === 'failed' && $data['refusalCode'] === 'empty_body')
			)
			->willReturn(null);
		$logger = $this->createMock(LoggerInterface::class);
		$messages = [];
		$logger->method('warning')->willReturnCallback(
			static function (string $message, array $context) use (&$messages): void {
				$messages[] = [$message, $context];
			}
		);

		$this->sender(writer: $writer, reader: $reader, logger: $logger)->send(self::ARGUMENT);

		$this->assertContains(['Portaliq: message box attempt was not logged', ['app' => 'dossiq', 'status' => 'failed']], $messages);
	}//end testAnUnloggedAttemptIsWarnedAbout()


	/**
	 * A reader whose account store holds account-1 for s1.
	 *
	 * @return PortalObjectReader&\PHPUnit\Framework\MockObject\MockObject
	 */
	private function reader(): PortalObjectReader {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef): array {
				$this->accountReads++;
				return ($subjectRef === 's1' ? [['@self' => ['id' => 'account-1']]] : []);
			}
		);

		return $reader;
	}//end reader()


	/**
	 * The sender over an organisation that offers the message box and a case
	 * app that names a recipient.
	 *
	 * @param PortalObjectWriter      $writer The writer.
	 * @param PortalObjectReader|null $reader The reader.
	 * @param LoggerInterface|null    $logger The logger.
	 *
	 * @return MessageBoxSender
	 */
	private function sender(PortalObjectWriter $writer, ?PortalObjectReader $reader=null, ?LoggerInterface $logger=null): MessageBoxSender {
		$orgConfig = $this->createMock(PortalOrganisationConfigService::class);
		$orgConfig->method('messageBox')->willReturn(['sourceId' => 'source-1']);
		$provider = new class {
			/**
			 * The recipient of a message.
			 *
			 * @param string $id The message.
			 *
			 * @return string
			 */
			public function recipientOf(string $id): string {
				return 'recipient-'.$id;
			}
		};
		$locator = $this->createMock(PortalProviderLocatorInterface::class);
		$locator->method('locate')->willReturn($provider);

		return new MessageBoxSender(
			$orgConfig,
			$locator,
			($reader ?? $this->reader()),
			$writer,
			$this->createMock(IEventDispatcher::class),
			($logger ?? $this->createMock(LoggerInterface::class)),
			'OCA\\Portaliq\\Tests\\Absent\\SendEvent'
		);
	}//end sender()
}//end class
