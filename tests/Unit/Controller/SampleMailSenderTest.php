<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\SampleMail;
use OCA\Portaliq\Controller\SampleMailSender;
use OCA\Portaliq\Kernel\Contracts\MailTemplateRendererInterface;
use OCA\Portaliq\Service\Mail\RecipientMask;
use OCP\AppFramework\Http;
use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The admin's test mail: rendered from the template's sample values, sent to the
 * address given, answered with the address masked, and a 502 when it is not sent.
 *
 * @spec openspec/changes/archive/2026-11-25-mail-templates-admin-screen/tasks.md
 */
#[CoversClass(SampleMailSender::class)]
#[UsesClass(SampleMail::class)]
#[UsesClass(RecipientMask::class)]
class SampleMailSenderTest extends TestCase {

	/**
	 * The template the message is built from.
	 *
	 * @var IEMailTemplate&MockObject
	 */
	private IEMailTemplate $template;

	/**
	 * The message the mailer sends.
	 *
	 * @var IMessage&MockObject
	 */
	private IMessage $message;

	/**
	 * The mailer.
	 *
	 * @var IMailer&MockObject
	 */
	private IMailer $mailer;

	/**
	 * Previews echo the text they render, marked with the template key.
	 *
	 * @var MailTemplateRendererInterface&MockObject
	 */
	private MailTemplateRendererInterface $renderer;

	/**
	 * The logger.
	 *
	 * @var LoggerInterface&MockObject
	 */
	private LoggerInterface $logger;

	/**
	 * Build the mocks.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->template = $this->createMock(IEMailTemplate::class);
		$this->message  = $this->createMock(IMessage::class);
		$this->mailer   = $this->createMock(IMailer::class);
		$this->mailer->method('createEMailTemplate')->willReturn($this->template);
		$this->mailer->method('createMessage')->willReturn($this->message);
		$this->renderer = $this->createMock(MailTemplateRendererInterface::class);
		$this->renderer->method('preview')->willReturnCallback(
			static fn (string $key, string $text): string => '['.$key.'] '.$text
		);
		$this->logger = $this->createMock(LoggerInterface::class);
	}//end setUp()

	/**
	 * The sender under test.
	 *
	 * @return SampleMailSender
	 */
	private function sender(): SampleMailSender {
		return new SampleMailSender(mailer: $this->mailer, renderer: $this->renderer, logger: $this->logger);
	}//end sender()

	/**
	 * A sent test mail renders the subject on one line and the body, goes to the address
	 * given, and the answer shows that address masked.
	 *
	 * @return void
	 */
	public function testASentMailRendersSubjectAndBodyAndAnswersWithTheMaskedAddress(): void {
		$this->template->expects($this->once())->method('setSubject')->with('[reference-link] Follow your case at Voorbeeld');
		$this->template->expects($this->once())->method('addBodyText')->with("[reference-link] Hello,\n\nthe link");
		$this->template->expects($this->once())->method('addHeader');
		$this->template->expects($this->once())->method('addFooter');
		$this->message->expects($this->once())->method('setTo')->with(['anna@example.org']);
		$this->message->expects($this->once())->method('useTemplate')->with($this->template);
		$this->mailer->expects($this->once())->method('send')->with($this->message)->willReturn([]);

		$sample   = new SampleMail(templateKey: 'reference-link', subject: "Follow your case\n  at   Voorbeeld", body: "Hello,\n\nthe link", email: 'anna@example.org');
		$response = $this->sender()->send(sample: $sample);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['sent' => true, 'to' => (new RecipientMask())->mask(email: 'anna@example.org')], $response->getData());
		$this->assertStringNotContainsString('anna@', (string) $response->getData()['to']);
	}//end testASentMailRendersSubjectAndBodyAndAnswersWithTheMaskedAddress()

	/**
	 * An empty subject and body fall back to the template's label.
	 *
	 * @return void
	 */
	public function testAnEmptySubjectAndBodyFallBackToTheTemplateLabel(): void {
		$label = (string) MailTemplateRendererInterface::TEMPLATES['reference-link']['label'];
		$this->template->expects($this->once())->method('setSubject')->with('[reference-link] '.$label);
		$this->template->expects($this->once())->method('addBodyText')->with('[reference-link] '.$label);
		$this->mailer->method('send')->willReturn([]);

		$response = $this->sender()->send(sample: new SampleMail(templateKey: 'reference-link', subject: '  ', body: '', email: 'anna@example.org'));

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
	}//end testAnEmptySubjectAndBodyFallBackToTheTemplateLabel()

	/**
	 * A recipient the mailer reports as failed is answered with a 502 and no address.
	 *
	 * @return void
	 */
	public function testAFailedRecipientIsABadGateway(): void {
		$this->mailer->method('send')->willReturn(['anna@example.org']);

		$response = $this->sender()->send(sample: new SampleMail(templateKey: 'reference-link', subject: 's', body: 'b', email: 'anna@example.org'));

		$this->assertSame(Http::STATUS_BAD_GATEWAY, $response->getStatus());
		$this->assertSame(['error' => 'not_sent'], $response->getData());
	}//end testAFailedRecipientIsABadGateway()

	/**
	 * A mailer that throws is answered with a 502, and the log names only the failure's class.
	 *
	 * @return void
	 */
	public function testAThrowingMailerIsABadGatewayAndLogsOnlyTheFailureClass(): void {
		$this->mailer->method('send')->willThrowException(new RuntimeException('smtp secret detail'));
		$this->logger->expects($this->once())->method('warning')->with('Portaliq: test mail not sent', ['exception' => RuntimeException::class]);

		$response = $this->sender()->send(sample: new SampleMail(templateKey: 'reference-link', subject: 's', body: 'b', email: 'anna@example.org'));

		$this->assertSame(Http::STATUS_BAD_GATEWAY, $response->getStatus());
		$this->assertSame(['error' => 'not_sent'], $response->getData());
	}//end testAThrowingMailerIsABadGatewayAndLogsOnlyTheFailureClass()
}//end class
