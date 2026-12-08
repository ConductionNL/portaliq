<?php

/**
 * Unit tests for AccountExport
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

use OCA\Portaliq\Service\Export\AccountExport;
use OCA\Portaliq\Service\Export\AccountExportArchive;
use OCA\Portaliq\Service\Export\AccountExportStore;
use OCA\Portaliq\Service\Mail\MailLog;
use OCA\Portaliq\Service\Mail\MailSite;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalDeepLinkBuilder;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IL10N;
use OCP\L10N\IFactory;
use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The export request: refusals, the zip kept under a token, the mail and the take.
 *
 * @covers \OCA\Portaliq\Service\Export\AccountExport
 * @uses   \OCA\Portaliq\Service\Export\AccountExportArchive
 *
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */
class AccountExportTest extends TestCase {

	/**
	 * The store.
	 *
	 * @var AccountExportStore&MockObject
	 */
	private AccountExportStore $store;

	/**
	 * The accounts.
	 *
	 * @var PortalAccountService&MockObject
	 */
	private PortalAccountService $accounts;

	/**
	 * The mailer.
	 *
	 * @var IMailer&MockObject
	 */
	private IMailer $mailer;

	/**
	 * The mail template.
	 *
	 * @var IEMailTemplate&MockObject
	 */
	private IEMailTemplate $template;

	/**
	 * The message.
	 *
	 * @var IMessage&MockObject
	 */
	private IMessage $message;

	/**
	 * The logger.
	 *
	 * @var LoggerInterface&MockObject
	 */
	private LoggerInterface $logger;

	/**
	 * The mail log.
	 *
	 * @var MailLog&MockObject
	 */
	private MailLog $mailLog;

	/**
	 * The site.
	 *
	 * @var MailSite&MockObject
	 */
	private MailSite $site;

	/**
	 * Build the mocks.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->store    = $this->createMock(AccountExportStore::class);
		$this->accounts = $this->createMock(PortalAccountService::class);
		$this->mailer   = $this->createMock(IMailer::class);
		$this->template = $this->createMock(IEMailTemplate::class);
		$this->message  = $this->createMock(IMessage::class);
		$this->logger   = $this->createMock(LoggerInterface::class);
		$this->mailLog  = $this->createMock(MailLog::class);
		$this->site     = $this->createMock(MailSite::class);
		$this->mailer->method('createEMailTemplate')->willReturn($this->template);
		$this->mailer->method('createMessage')->willReturn($this->message);
		$this->site->method('portal')->willReturn(['slug' => ' gemeente ']);
		$this->site->method('name')->willReturn('Gemeente X');
		$this->site->method('language')->willReturn('nl');
	}//end setUp()

	/**
	 * The service under test.
	 *
	 * @param bool $withLog Whether a mail log is present.
	 *
	 * @return AccountExport
	 */
	private function export(bool $withLog=true): AccountExport {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(fn (string $text, array $args=[]): string => vsprintf($text, $args));
		$factory = $this->createMock(IFactory::class);
		$factory->method('get')->with('portaliq', 'nl')->willReturn($l10n);
		$links = $this->createMock(PortalDeepLinkBuilder::class);
		$links->method('forSite')->with('gemeente', 'org-1')->willReturn('https://site.example/gemeente');
		$time = $this->createMock(ITimeFactory::class);
		$time->method('getTime')->willReturn(1700000000);

		return new AccountExport(
			store: $this->store,
			archive: new AccountExportArchive(),
			accounts: $this->accounts,
			mailer: $this->mailer,
			l10nFactory: $factory,
			deepLinks: $links,
			site: $this->site,
			time: $time,
			logger: $this->logger,
			mailLog: ($withLog === true) ? $this->mailLog : null,
		);
	}//end export()

	/**
	 * The parts handed to the archive.
	 *
	 * @return array<int, array{app: string, collection: string, title: string, rows: array}>
	 */
	private function parts(): array {
		return [['app' => 'portaliq', 'collection' => 'cases', 'title' => 'Cases', 'rows' => [['id' => 1]]]];
	}//end parts()

	/**
	 * A valid, active account.
	 *
	 * @return void
	 */
	private function activeAccount(): void {
		$this->accounts->method('findBySubjectRef')->with('wilma')->willReturn(['status' => 'active', 'email' => ' wilma@example.org ']);
		$this->mailer->method('validateMailAddress')->with('wilma@example.org')->willReturn(true);
	}//end activeAccount()

	/**
	 * TooSoon asks the store with the subject and the clock.
	 *
	 * @return void
	 */
	public function testTooSoonAsksTheStore(): void {
		$this->store->expects($this->once())->method('askedRecently')->with('wilma', 1700000000)->willReturn(true);
		$this->assertTrue($this->export()->tooSoon(['subjectRef' => 'wilma']));
	}//end testTooSoonAsksTheStore()

	/**
	 * No subject fails; asked recently is too soon.
	 *
	 * @return void
	 */
	public function testNoSubjectFailsAndARecentAskIsTooSoon(): void {
		$this->assertSame(AccountExport::FAILED, $this->export()->request([], $this->parts()));

		$this->store->method('askedRecently')->willReturn(true);
		$this->store->expects($this->never())->method('put');
		$this->assertSame(AccountExport::TOO_SOON, $this->export()->request(['subjectRef' => 'wilma'], $this->parts()));
	}//end testNoSubjectFailsAndARecentAskIsTooSoon()

	/**
	 * A void account, no address or an invalid address is no address.
	 *
	 * @return void
	 */
	public function testNoUsableAddressIsNoAddress(): void {
		$this->store->method('askedRecently')->willReturn(false);
		$this->store->expects($this->never())->method('put');
		$this->accounts->method('findBySubjectRef')->willReturnMap([
			['void', ['status' => PortalAccountService::STATUS_VOID, 'email' => 'a@example.org']],
			['none', null],
			['bad', ['status' => 'active', 'email' => 'not-an-address']],
		]);
		$this->mailer->method('validateMailAddress')->willReturn(false);

		$export = $this->export();
		foreach (['void', 'none', 'bad'] as $ref) {
			$this->assertSame(AccountExport::NO_ADDRESS, $export->request(['subjectRef' => $ref], $this->parts()), $ref);
		}
	}//end testNoUsableAddressIsNoAddress()

	/**
	 * The zip is kept, the ask marked and the link mailed and logged.
	 *
	 * @return void
	 */
	public function testTheZipIsKeptAndTheLinkMailed(): void {
		$this->activeAccount();
		$this->store->method('askedRecently')->willReturn(false);
		$this->store->expects($this->once())->method('put')
			->with('wilma', $this->callback(fn (string $zip): bool => str_starts_with($zip, 'PK')), 1700000000)
			->willReturn('tok123');
		$this->store->expects($this->once())->method('markAsked')->with('wilma', 1700000000);
		$this->template->expects($this->once())->method('setSubject')->with('Your data from Gemeente X');
		$this->template->expects($this->once())->method('addBodyButton')->with('Download your data', 'https://site.example/gemeente#download=tok123');
		$this->template->expects($this->exactly(2))->method('addBodyText');
		$this->message->expects($this->once())->method('setTo')->with(['wilma@example.org']);
		$this->message->expects($this->once())->method('useTemplate')->with($this->template);
		$this->mailer->expects($this->once())->method('send')->with($this->message)->willReturn([]);
		$this->mailLog->expects($this->once())->method('record')->with('gemeente', AccountExport::TEMPLATE_KEY, 'wilma@example.org', 'delivered');

		$this->assertSame(AccountExport::SENT, $this->export()->request(['subjectRef' => 'wilma', 'organisation' => 'org-1'], $this->parts()));
	}//end testTheZipIsKeptAndTheLinkMailed()

	/**
	 * A refused mail fails and is logged as failed; without a log it still fails.
	 *
	 * @return void
	 */
	public function testARefusedMailFails(): void {
		$this->activeAccount();
		$this->store->method('askedRecently')->willReturn(false);
		$this->store->method('put')->willReturn('tok');
		$this->mailer->method('send')->willReturn(['wilma@example.org']);
		$this->mailLog->expects($this->once())->method('record')->with('gemeente', AccountExport::TEMPLATE_KEY, 'wilma@example.org', 'failed');

		$subject = ['subjectRef' => 'wilma', 'organisation' => 'org-1'];
		$this->assertSame(AccountExport::FAILED, $this->export()->request($subject, $this->parts()));
		$this->assertSame(AccountExport::FAILED, $this->export(withLog: false)->request($subject, $this->parts()));
	}//end testARefusedMailFails()

	/**
	 * A thrown failure is logged without the subject and fails.
	 *
	 * @return void
	 */
	public function testAThrownFailureIsLoggedAndFails(): void {
		$this->activeAccount();
		$this->store->method('askedRecently')->willReturn(false);
		$this->store->method('put')->willThrowException(new RuntimeException('disk full'));
		$this->store->expects($this->never())->method('markAsked');
		$this->logger->expects($this->once())->method('warning')->with(
			'Portaliq: account export not made',
			['exception' => RuntimeException::class, 'message' => 'disk full']
		);

		$this->assertSame(AccountExport::FAILED, $this->export()->request(['subjectRef' => 'wilma'], $this->parts()));
	}//end testAThrownFailureIsLoggedAndFails()

	/**
	 * Take needs a subject and hands the store's answer back.
	 *
	 * @return void
	 */
	public function testTakeNeedsASubject(): void {
		$this->store->expects($this->once())->method('take')->with('wilma', 'tok', 1700000000)->willReturn('ZIP');
		$export = $this->export();
		$this->assertNull($export->take([], 'tok'));
		$this->assertSame('ZIP', $export->take(['subjectRef' => 'wilma'], 'tok'));
	}//end testTakeNeedsASubject()
}//end class
