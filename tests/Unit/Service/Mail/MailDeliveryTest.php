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
	 * @param IEMailTemplate     $mail    The mail expected on the message.
	 * @param array<int, string> $refused The recipients the server refuses.
	 *
	 * @return IMailer
	 */
	private function mailer(IEMailTemplate $mail, array $refused): IMailer {
		$message = $this->createMock(type: IMessage::class);
		$message->expects($this->once())->method('setTo')->with(recipients: ['a@example.org']);
		$message->expects($this->once())->method('useTemplate')->with(emailTemplate: $mail);

		$mailer = $this->createMock(type: IMailer::class);
		$mailer->method('createMessage')->willReturn($message);
		$mailer->expects($this->once())->method('send')->with(message: $message)->willReturn($refused);

		return $mailer;
	}

	/**
	 * The refused recipients come back as the mail server named them.
	 *
	 * @return void
	 */
	public function testRefusedNamesTheRecipientsTheServerRefused(): void {
		$mail = $this->createMock(type: IEMailTemplate::class);

		$mailer = $this->mailer(mail: $mail, refused: ['a@example.org']);

		$this->assertSame(expected: ['a@example.org'], actual: MailDelivery::refused(mailer: $mailer, email: 'a@example.org', mail: $mail));
	}

	/**
	 * A mail nobody refused is accepted.
	 *
	 * @return void
	 */
	public function testAcceptedIsTrueWhenNobodyWasRefused(): void {
		$mail = $this->createMock(type: IEMailTemplate::class);

		$this->assertTrue(condition: MailDelivery::accepted(mailer: $this->mailer(mail: $mail, refused: []), email: 'a@example.org', mail: $mail));
	}

	/**
	 * A mail the server refused is not accepted.
	 *
	 * @return void
	 */
	public function testAcceptedIsFalseWhenTheServerRefusedTheRecipient(): void {
		$mail = $this->createMock(type: IEMailTemplate::class);

		$mailer = $this->mailer(mail: $mail, refused: ['a@example.org']);

		$this->assertFalse(condition: MailDelivery::accepted(mailer: $mailer, email: 'a@example.org', mail: $mail));
	}
}
