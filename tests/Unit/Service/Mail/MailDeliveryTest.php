<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Mail;

use OCA\Portaliq\Service\Mail\MailDelivery;
use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use PHPUnit\Framework\TestCase;

/**
 * One finished mail goes to one address through the mail server.
 *
 * @spec exclude Shared mail helper; the @spec of each mail covers what it says and to whom.
 */
class MailDeliveryTest extends TestCase {

	/**
	 * A mailer whose server refuses the given recipients.
	 *
	 * @param IEMailTemplate $mail    The mail expected on the message.
	 * @param array<int, string> $refused The recipients the server refuses.
	 */
	private function mailer(IEMailTemplate $mail, array $refused): IMailer {
		$message = $this->createMock(IMessage::class);
		$message->expects($this->once())->method('setTo')->with(['a@example.org']);
		$message->expects($this->once())->method('useTemplate')->with($mail);

		$mailer = $this->createMock(IMailer::class);
		$mailer->method('createMessage')->willReturn($message);
		$mailer->expects($this->once())->method('send')->with($message)->willReturn($refused);

		return $mailer;
	}

	public function testRefusedNamesTheRecipientsTheServerRefused(): void {
		$mail = $this->createMock(IEMailTemplate::class);

		$this->assertSame(['a@example.org'], MailDelivery::refused($this->mailer($mail, ['a@example.org']), 'a@example.org', $mail));
	}

	public function testAcceptedIsTrueWhenNobodyWasRefused(): void {
		$mail = $this->createMock(IEMailTemplate::class);

		$this->assertTrue(MailDelivery::accepted($this->mailer($mail, []), 'a@example.org', $mail));
	}

	public function testAcceptedIsFalseWhenTheServerRefusedTheRecipient(): void {
		$mail = $this->createMock(IEMailTemplate::class);

		$this->assertFalse(MailDelivery::accepted($this->mailer($mail, ['a@example.org']), 'a@example.org', $mail));
	}
}
