<?php

/**
 * Unit tests for FormMailer::dispatch: the address-and-send step the intake form mails share.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\FormMailer;
use OCP\L10N\IFactory;
use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
class FormMailerDispatchTest extends TestCase {
	/**
	 * Send one mail through a FormMailer whose mail server answers with the given rejections.
	 *
	 * @param array<int, string> $rejected The recipients the mail server refused.
	 * @param IMessage           $message  The message the mailer hands out.
	 *
	 * @return bool What dispatch answered.
	 */
	private function dispatchWith(array $rejected, IMessage $message): bool {
		$mailer = $this->createMock(IMailer::class);
		$mailer->method('createMessage')->willReturn($message);
		$mailer->method('send')->willReturn($rejected);

		$form = new class(
			mailer: $mailer,
			l10nFactory: $this->createMock(IFactory::class),
			logger: $this->createMock(LoggerInterface::class),
			renderer: null
		) extends FormMailer {
			/**
			 * @param string         $email The address.
			 * @param IEMailTemplate $mail  The mail.
			 *
			 * @return bool
			 */
			public function go(string $email, IEMailTemplate $mail): bool {
				return $this->dispatch(email: $email, mail: $mail);
			}
		};

		return $form->go('resident@example.org', $this->createMock(IEMailTemplate::class));
	}//end dispatchWith()

	/**
	 * The mail goes to the one address, and an empty rejection list means it was taken.
	 *
	 * @return void
	 */
	public function testTheMailIsAddressedToTheRecipientAndReportedSent(): void {
		$message = $this->createMock(IMessage::class);
		$message->expects($this->once())->method('setTo')->with(['resident@example.org']);
		$message->expects($this->once())->method('useTemplate');

		$this->assertTrue($this->dispatchWith(rejected: [], message: $message));
	}//end testTheMailIsAddressedToTheRecipientAndReportedSent()

	/**
	 * A refused recipient makes dispatch answer false.
	 *
	 * @return void
	 */
	public function testARefusedRecipientIsReportedNotSent(): void {
		$this->assertFalse($this->dispatchWith(rejected: ['resident@example.org'], message: $this->createMock(IMessage::class)));
	}//end testARefusedRecipientIsReportedNotSent()
}//end class
