<?php

/**
 * Portaliq Form Confirmation Mailer (form-statements-intro-and-confirmation-mail)
 *
 * @category Intake
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use DateTimeImmutable;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\FormConfirmationMailerInterface;
use OCA\Portaliq\Service\Mail\MailLog;
use OCA\Portaliq\Service\Mail\MailTemplateRenderer;
use OCP\IL10N;
use OCP\L10N\IFactory;
use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Mails the resident the reference of a submitted form and a summary of the
 * answers.
 *
 * The address is the form's own e-mail answer. A mail is sent once, after the
 * submission has its reference, and the caller records whether it went out so
 * a refusal shows as "Bevestiging mislukt". The receipt PDF is not attached:
 * this app has no PDF writer yet.
 *
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
 */
class FormConfirmationMailer implements FormConfirmationMailerInterface {
	private const DEFAULT_LANGUAGE = 'nl';

	/**
	 * Constructor.
	 *
	 * @param IMailer         $mailer      Sends the mail.
	 * @param IFactory        $l10nFactory Gives the portal's language.
	 * @param LoggerInterface $logger      Logs a mail that was not sent.
	 * @param MailTemplateRenderer|null $renderer Swaps in a portal's own text.
	 * @param MailLog|null    $mailLog     Logs each send, with the address masked.
	 */
	public function __construct(
		private readonly IMailer $mailer,
		private readonly IFactory $l10nFactory,
		private readonly LoggerInterface $logger,
		private readonly ?MailTemplateRenderer $renderer=null,
		private readonly ?MailLog $mailLog=null,
	) {
	}//end __construct()

	/**
	 * The address in the form's answers: its first e-mail field that holds a valid one.
	 *
	 * @param array<int, array<string, mixed>> $fields  The form's fields.
	 * @param array<string, mixed>             $answers The accepted answers.
	 *
	 * @return string The address, or ''.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	public function addressIn(array $fields, array $answers): string {
		foreach ($fields as $field) {
			$name = (string)($field['name'] ?? '');
			if (($field['type'] ?? '') !== 'email' || is_string($answers[$name] ?? null) === false) {
				continue;
			}

			$address = trim($answers[$name]);
			if ($this->mailer->validateMailAddress($address) === true) {
				return $address;
			}
		}

		return '';
	}//end addressIn()

	/**
	 * Send the confirmation.
	 *
	 * @param string                                       $email     The address.
	 * @param array<string, mixed>                         $site      The portal.
	 * @param string                                       $reference The submission's reference.
	 * @param string                                       $formName  The form's name.
	 * @param array<int, array{label: string, value: string}> $summary   The answers to repeat.
	 * @param array<string, mixed>                         $moments   The destination's confirmation moments: receivedAt, termStartsAt, deadline.
	 *
	 * @return bool True when the mail server took it.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	public function send(string $email, array $site, string $reference, string $formName, array $summary, array $moments = []): bool {
		try {
			$l10n = $this->l10nFor(site: $site);

			$mail  = $this->mailer->createEMailTemplate('portaliq.form.confirmation', []);
			$slug  = trim((string)($site['slug'] ?? ''));
			$text  = $this->confirmationText(l10n: $l10n, site: $site, reference: $reference, formName: $formName);
			$lines = array_merge($this->momentLines(l10n: $l10n, moments: $moments), $this->summaryLines(summary: $summary));
			$this->writeMail(mail: $mail, l10n: $l10n, text: $text, lines: $lines);

			return $this->deliver(mail: $mail, email: $email, slug: $slug, reference: $reference);
		} catch (Throwable $failure) {
			// The exception's own message is left out: a transport error may quote the recipient or the body.
			$this->logger->warning('Portaliq: form confirmation mail not sent', ['exception' => get_class($failure)]);
			$this->logSend(slug: trim((string)($site['slug'] ?? '')), email: $email, reference: $reference, sent: false);

			return false;
		}
	}//end send()

	/**
	 * The portal's language: its first locale, or the default.
	 *
	 * @param array<string, mixed> $site The portal.
	 *
	 * @return IL10N
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	private function l10nFor(array $site): IL10N {
		$locales  = (array)($site['locales'] ?? []);
		$language = self::DEFAULT_LANGUAGE;
		if (is_string($locales[0] ?? null) === true && $locales[0] !== '') {
			$language = $locales[0];
		}

		return $this->l10nFactory->get(AppIdentity::APP_ID, $language);
	}//end l10nFor()

	/**
	 * The confirmation's subject and body, through the portal's mail template when one renders.
	 *
	 * @param IL10N                $l10n      The portal's language.
	 * @param array<string, mixed> $site      The portal.
	 * @param string               $reference The submission's reference.
	 * @param string               $formName  The form's name.
	 *
	 * @return array{subject: string, body: string}
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	private function confirmationText(IL10N $l10n, array $site, string $reference, string $formName): array {
		$slug = trim((string)($site['slug'] ?? ''));
		$text = [
			'subject' => $l10n->t('We have received your request'),
			'body' => $l10n->t('Your request %1$s has been received under reference %2$s.', [$formName, $reference]),
		];
		if ($this->renderer !== null) {
			$text = $this->renderer->render(
				portal: $slug,
				key: 'form-confirmation',
				values: ['portal' => trim((string)($site['title'] ?? '')), 'reference' => $reference, 'formName' => $formName],
				subject: $text['subject'],
				body: $text['body']
			);
		}

		return $text;
	}//end confirmationText()

	/**
	 * The answers to repeat, one line each.
	 *
	 * @param array<int, array{label: string, value: string}> $summary The answers to repeat.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	private function summaryLines(array $summary): array {
		$lines = [];
		foreach ($summary as $line) {
			$lines[] = $line['label'] . ': ' . $line['value'];
		}

		return $lines;
	}//end summaryLines()

	/**
	 * Write the subject, heading, body and extra lines into the mail.
	 *
	 * @param IEMailTemplate                     $mail  The mail template.
	 * @param IL10N                              $l10n  The portal's language.
	 * @param array{subject: string, body: string} $text  The subject and body.
	 * @param array<int, string>                 $lines The lines after the body.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	private function writeMail(IEMailTemplate $mail, IL10N $l10n, array $text, array $lines): void {
		$mail->setSubject($text['subject']);
		$mail->addHeader();
		$mail->addHeading($l10n->t('We have received your request'));
		$mail->addBodyText($text['body']);
		foreach ($lines as $line) {
			$mail->addBodyText($line);
		}

		$mail->addFooter();
	}//end writeMail()

	/**
	 * Send the mail and log the send.
	 *
	 * @param IEMailTemplate $mail      The written mail.
	 * @param string         $email     The address.
	 * @param string         $slug      The portal slug.
	 * @param string         $reference The submission's reference.
	 *
	 * @return bool True when the mail server took it.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	private function deliver(IEMailTemplate $mail, string $email, string $slug, string $reference): bool {
		$message = $this->mailer->createMessage();
		$message->setTo([$email]);
		$message->useTemplate($mail);

		$sent = (count($this->mailer->send($message)) === 0);
		$this->logSend(slug: $slug, email: $email, reference: $reference, sent: $sent);

		return $sent;
	}//end deliver()

	/**
	 * The lines naming when the request arrived, when its term starts and
	 * when a decision is due, for each moment the destination answered.
	 *
	 * @param IL10N                $l10n    The portal's language.
	 * @param array<string, mixed> $moments The destination's confirmation moments.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.4
	 */
	private function momentLines(IL10N $l10n, array $moments): array {
		$lines    = [];
		$received = $this->dayOf(value: ($moments['receivedAt'] ?? null));
		if ($received !== '') {
			$lines[] = $l10n->t('Received on %1$s.', [$received]);
		}

		$term = $this->dayOf(value: ($moments['termStartsAt'] ?? null));
		if ($term !== '') {
			$lines[] = $l10n->t('The term starts on %1$s.', [$term]);
		}

		$deadline = $this->dayOf(value: ($moments['deadline'] ?? null));
		if ($deadline !== '') {
			$lines[] = $l10n->t('You can expect a decision by %1$s.', [$deadline]);
		}

		return $lines;
	}//end momentLines()

	/**
	 * A moment as a day (`d-m-Y`), or '' when it is not a date.
	 *
	 * @param mixed $value An ISO 8601 date or date-time.
	 *
	 * @return string
	 */
	private function dayOf(mixed $value): string {
		if (is_string($value) === false || trim($value) === '') {
			return '';
		}

		try {
			return (new DateTimeImmutable($value))->format('d-m-Y');
		} catch (Throwable) {
			return '';
		}
	}//end dayOf()

	/**
	 * Log one send; never a reason to fail the mail.
	 *
	 * @param string $slug      The portal slug.
	 * @param string $email     The recipient.
	 * @param string $reference The submission's reference.
	 * @param bool   $sent      Whether the mail server took it.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-25-mail-templates-admin-screen/tasks.md#t03
	 */
	private function logSend(string $slug, string $email, string $reference, bool $sent): void {
		if ($this->mailLog === null) {
			return;
		}

		try {
			$status = 'failed';
			if ($sent === true) {
				$status = 'delivered';
			}

			$this->mailLog->record(portal: $slug, templateKey: 'form-confirmation', email: $email, status: $status, caseRef: $reference);
		} catch (Throwable) {
			// The log is a convenience; the mail has gone either way.
		}
	}//end logSend()
}//end class
