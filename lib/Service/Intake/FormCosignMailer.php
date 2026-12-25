<?php

/**
 * Portaliq Form Cosign Mailer
 *
 * Mails the co-signer the invitation with its personal link and deadline, and
 * tells the submitter when the co-signer refused or the deadline passed.
 *
 * The link opens the portal's co-sign page with the code in its fragment
 * (`?route=/mede-ondertekenen#cosign=<code>`, board CoSign: "U hoeft
 * geen code in te voeren"). A fragment never reaches a server or a log; the
 * page keeps the code in the tab and strips it from the address.
 *
 * @category Service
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
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use DateTimeImmutable;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\Mail\MailTemplateRenderer;
use OCP\IL10N;
use OCP\L10N\IFactory;
use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The template `form-cosign-invite`: a portal may write its own text for it.
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
class FormCosignMailer {
	/**
	 * Constructor.
	 *
	 * @param IMailer                   $mailer      Sends the mail.
	 * @param IFactory                  $l10nFactory Gives the portal's language.
	 * @param LoggerInterface           $logger      Logs a mail that was not sent.
	 * @param MailTemplateRenderer|null $renderer    Swaps in a portal's own text.
	 */
	public function __construct(
		private readonly IMailer $mailer,
		private readonly IFactory $l10nFactory,
		private readonly LoggerInterface $logger,
		private readonly ?MailTemplateRenderer $renderer=null,
	) {
	}//end __construct()

	/**
	 * Invite the co-signer: a personal link to the co-sign page, and the deadline.
	 *
	 * The request carries the code (six characters in two groups), the
	 * deadline (ISO 8601), the form's name and the personal link
	 * (PortalCosignFlow::cosignLink()).
	 *
	 * @param array{email: string, name?: string} $invitee The co-signer: address, and name ('' when the form asks none).
	 * @param array<string, string>               $request The code, deadline, formName and link.
	 * @param array<string, mixed>                $site    The portal.
	 *
	 * @return bool True when the mail server took it.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	public function invite(array $invitee, array $request, array $site): bool {
		$l10n     = $this->l10nFor(site: $site);
		$day      = self::dayOf(value: $request['deadline']);
		$link     = $request['link'];
		$text     = $this->inviteText(site: $site, invite: ['request' => $request, 'l10n' => $l10n, 'day' => $day]);

		$name     = trim((string)($invitee['name'] ?? ''));
		$greeting = '';
		if ($name !== '') {
			$greeting = $l10n->t('Dear %1$s,', [$name]);
		}

		return $this->deliver(
			email: $invitee['email'],
			text: $text,
			layout: [
				'heading' => $l10n->t('Co-sign a request'),
				'lines' => [$l10n->t('Open the link below and sign in with your DigiD. The link is personal and works until %1$s.', [$day])],
				'template' => 'portaliq.form.cosigninvite',
				'greeting' => $greeting,
				'button' => ['label' => $l10n->t('View the request and co-sign'), 'link' => $link],
			]
		);
	}//end invite()

	/**
	 * The invitation's subject and body.
	 *
	 * @param array<string, mixed>                                              $site   The portal.
	 * @param array{request: array<string, string>, l10n: IL10N, day: string} $invite Request, language and deadline day.
	 *
	 * @return array{subject: string, body: string}
	 */
	private function inviteText(array $site, array $invite): array {
		$request = $invite['request'];

		return $this->text(
			site: $site,
			key: 'form-cosign-invite',
			values: [
				'portal' => trim((string)($site['title'] ?? '')),
				'code' => $request['code'],
				'deadline' => $invite['day'],
				'formName' => $request['formName'],
				'link' => $request['link'],
			],
			default: $this->inviteDefault(l10n: $invite['l10n'], formName: $request['formName'])
		);
	}//end inviteText()

	/**
	 * The invitation's default subject and body.
	 *
	 * @param IL10N  $l10n     The portal's language.
	 * @param string $formName The form's name.
	 *
	 * @return array{subject: string, body: string}
	 */
	private function inviteDefault(IL10N $l10n, string $formName): array {
		return [
			'subject' => $l10n->t('Would you co-sign a request?'),
			'body' => $l10n->t('You are asked to co-sign the request "%1$s". We only handle the request after that.', [$formName]),
		];
	}//end inviteDefault()

	/**
	 * The subject and body: the portal's own text when it wrote one, else the default.
	 *
	 * @param array<string, mixed>                 $site    The portal.
	 * @param string                               $key     The template key.
	 * @param array<string, string>                $values  The template's variables.
	 * @param array{subject: string, body: string} $default The default text.
	 *
	 * @return array{subject: string, body: string}
	 */
	private function text(array $site, string $key, array $values, array $default): array {
		if ($this->renderer === null) {
			return $default;
		}

		return $this->renderer->render(
			portal: trim((string)($site['slug'] ?? '')),
			key: $key,
			values: $values,
			subject: $default['subject'],
			body: $default['body']
		);
	}//end text()

	/**
	 * Write and send one mail; a failure is logged without the recipient.
	 *
	 * The layout holds `heading`, `lines` (more lines under the body),
	 * `template` (the mail template id), optionally `greeting` (the
	 * salutation) and optionally `button` (`label` and `link`).
	 *
	 * @param string                               $email  The address.
	 * @param array{subject: string, body: string} $text   The subject and body.
	 * @param array<string, mixed>                 $layout The heading, lines, template, greeting and button.
	 *
	 * @return bool True when the mail server took it.
	 */
	private function deliver(string $email, array $text, array $layout): bool {
		try {
			$mail = $this->template(text: $text, layout: $layout);
			$message = $this->mailer->createMessage();
			$message->setTo([$email]);
			$message->useTemplate($mail);

			return (count($this->mailer->send($message)) === 0);
		} catch (Throwable $failure) {
			// The exception's own message is left out: a transport error may quote the recipient.
			$this->logger->warning('Portaliq: co-sign mail not sent', ['exception' => get_class($failure), 'app' => AppIdentity::APP_ID]);

			return false;
		}
	}//end deliver()

	/**
	 * The mail: header, heading, greeting, body, lines, button and footer.
	 *
	 * @param array{subject: string, body: string} $text   The subject and body.
	 * @param array<string, mixed>                 $layout The heading, lines, template, greeting and button.
	 *
	 * @return IEMailTemplate
	 */
	private function template(array $text, array $layout): IEMailTemplate {
		$greeting = (string)($layout['greeting'] ?? '');
		$mail = $this->mailer->createEMailTemplate((string)$layout['template'], []);
		$mail->setSubject($text['subject']);
		$mail->addHeader();
		$mail->addHeading((string)$layout['heading']);
		if ($greeting !== '') {
			$mail->addBodyText($greeting);
		}

		$mail->addBodyText($text['body']);
		$this->addClosing(mail: $mail, layout: $layout);
		$mail->addFooter();

		return $mail;
	}//end template()

	/**
	 * Add the layout's extra lines and its button to the mail.
	 *
	 * @param IEMailTemplate       $mail   The mail.
	 * @param array<string, mixed> $layout The heading, lines, template, greeting and button.
	 *
	 * @return void
	 */
	private function addClosing(IEMailTemplate $mail, array $layout): void {
		$button = (array)($layout['button'] ?? []);
		foreach ((array)$layout['lines'] as $line) {
			$mail->addBodyText((string)$line);
		}

		if ((string)($button['link'] ?? '') !== '') {
			$mail->addBodyButton((string)($button['label'] ?? ''), (string)$button['link']);
		}
	}//end addClosing()

	/**
	 * The day of an ISO 8601 moment, `Y-m-d`; the value itself when it does not parse.
	 *
	 * @param string $value The moment.
	 *
	 * @return string
	 */
	private static function dayOf(string $value): string {
		try {
			return (new DateTimeImmutable($value))->format('Y-m-d');
		} catch (Throwable) {
			return $value;
		}
	}//end dayOf()

	/**
	 * The portal's first language, or Dutch.
	 *
	 * @param array<string, mixed> $site The portal.
	 *
	 * @return IL10N
	 */
	private function l10nFor(array $site): IL10N {
		return (new FormSiteLanguage(l10nFactory: $this->l10nFactory))->l10n(site: $site);
	}//end l10nFor()
}//end class
