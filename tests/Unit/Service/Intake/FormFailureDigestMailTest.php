<?php

/**
 * A portal's own text for the form failure digest replaces the default.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\FormFailureDigestMail;
use OCA\Portaliq\Service\Mail\MailTemplateRenderer;
use OCP\IL10N;
use OCP\L10N\IFactory;
use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \OCA\Portaliq\Service\Intake\FormFailureDigestMail
 *
 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
 */
class FormFailureDigestMailTest extends TestCase {

	public function testAPortalsOwnTextIsSentInsteadOfTheDefault(): void {
		$l = $this->createMock(IL10N::class);
		$l->method('t')->willReturnCallback(static fn (string $text, array $p = []): string => vsprintf($text, $p));
		$l10n = $this->createMock(IFactory::class);
		$l10n->expects($this->once())->method('get')->with('portaliq', 'en')->willReturn($l);

		$renderer = $this->createMock(MailTemplateRenderer::class);
		$renderer->expects($this->once())->method('render')->with(
			'loket',
			FormFailureDigestMail::TEMPLATE,
			['portal' => 'Loket', 'count' => '3'],
			'Form submits that failed: Loket',
			$this->stringContains('3 submits on Loket')
		)->willReturn(['subject' => 'Eigen onderwerp', 'body' => 'Eigen tekst', 'overridden' => true]);

		$template = $this->createMock(IEMailTemplate::class);
		$template->expects($this->once())->method('setSubject')->with('Eigen onderwerp');
		$bodies = [];
		$template->method('addBodyText')->willReturnCallback(function (string $text) use (&$bodies): void {
			$bodies[] = $text;
		});
		$message = $this->createMock(IMessage::class);
		$message->expects($this->once())->method('setTo')->with(['admin@example.org']);
		$mailer = $this->createMock(IMailer::class);
		$mailer->method('createEMailTemplate')->willReturn($template);
		$mailer->method('createMessage')->willReturn($message);
		$mailer->method('send')->willReturn([]);

		$sent = (new FormFailureDigestMail($mailer, $l10n, $this->createMock(LoggerInterface::class), $renderer))->send(
			'admin@example.org',
			['title' => 'Loket', 'slug' => 'loket', 'locales' => ['en']],
			['aanvraag' => ['title' => 'Aanvraag', 'codes' => ['OF-1', 'OF-2']], 'melding' => ['title' => 'Melding', 'codes' => ['OF-3']]]
		);

		$this->assertTrue($sent);
		$this->assertSame(['Eigen tekst', 'Aanvraag (aanvraag): 2 × OF-1, OF-2', 'Melding (melding): 1 × OF-3'], $bodies);
	}//end testAPortalsOwnTextIsSentInsteadOfTheDefault()
}//end class
