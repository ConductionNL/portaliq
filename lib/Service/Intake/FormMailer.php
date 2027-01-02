<?php

/**
 * Portaliq FormMailer
 *
 * What the mails of an intake form share: the mailer, the portal's language
 * and the portal's own text for a template.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2027 Conduction B.V.
 *
 * @category  Service
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Service\Mail\MailTemplateRenderer;
use OCP\IL10N;
use OCP\L10N\IFactory;
use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;

/**
 * The base of the intake form mails.
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
abstract class FormMailer {
	/**
	 * Constructor.
	 *
	 * @param IMailer                   $mailer      Sends the mail.
	 * @param IFactory                  $l10nFactory Gives the portal's language.
	 * @param LoggerInterface           $logger      Logs a mail that was not sent.
	 * @param MailTemplateRenderer|null $renderer    Swaps in a portal's own text.
	 */
	public function __construct(
		protected readonly IMailer $mailer,
		protected readonly IFactory $l10nFactory,
		protected readonly LoggerInterface $logger,
		protected readonly ?MailTemplateRenderer $renderer=null,
	) {
	}//end __construct()

	/**
	 * The portal's first language, or Dutch.
	 *
	 * @param array<string, mixed> $site The portal.
	 *
	 * @return IL10N
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	protected function l10nFor(array $site): IL10N {
		return (new FormSiteLanguage(l10nFactory: $this->l10nFactory))->l10n(site: $site);
	}//end l10nFor()

	/**
	 * The subject and body: the portal's own text when it wrote one, else the default.
	 *
	 * @param array<string, mixed>                 $site    The portal.
	 * @param string                               $key     The template key.
	 * @param array<string, string>                $values  The template's variables.
	 * @param array{subject: string, body: string} $default The default text.
	 *
	 * @return array{subject: string, body: string}
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	protected function portalText(array $site, string $key, array $values, array $default): array {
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
	}//end portalText()

	/**
	 * Address the mail to one recipient and hand it to the mail server.
	 *
	 * @param string         $email The address.
	 * @param IEMailTemplate $mail  The finished mail.
	 *
	 * @return bool True when the mail server took it.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	protected function dispatch(string $email, IEMailTemplate $mail): bool {
		$message = $this->mailer->createMessage();
		$message->setTo([$email]);
		$message->useTemplate($mail);

		return (count($this->mailer->send($message)) === 0);
	}//end dispatch()
}//end class
