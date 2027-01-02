<?php

/**
 * Portaliq Mail Delivery
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Mail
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
 * @spec exclude Shared mail helper; the @spec of each mail covers what it says and to whom.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Mail;

use OCP\Mail\IEMailTemplate;
use OCP\Mail\IMailer;

/**
 * Hands one finished mail template to the mail server for one recipient.
 *
 * @spec exclude Shared mail helper; the @spec of each mail covers what it says and to whom.
 */
final class MailDelivery {

	/**
	 * Send the mail to one address.
	 *
	 * @param IMailer        $mailer The mail server.
	 * @param string         $email  The recipient.
	 * @param IEMailTemplate $mail   The finished mail.
	 *
	 * @return array<int, string> The recipients the mail server refused; empty when it took the mail.
	 *
	 * @spec exclude Shared mail helper; the @spec of each mail covers what it says and to whom.
	 */
	public static function refused(IMailer $mailer, string $email, IEMailTemplate $mail): array {
		$message = $mailer->createMessage();
		$message->setTo([$email]);
		$message->useTemplate($mail);

		return $mailer->send($message);
	}//end refused()

	/**
	 * Send the mail to one address and say whether the mail server took it.
	 *
	 * @param IMailer        $mailer The mail server.
	 * @param string         $email  The recipient.
	 * @param IEMailTemplate $mail   The finished mail.
	 *
	 * @return bool True when the mail server took it.
	 *
	 * @spec exclude Shared mail helper; the @spec of each mail covers what it says and to whom.
	 */
	public static function accepted(IMailer $mailer, string $email, IEMailTemplate $mail): bool {
		return (count(self::refused(mailer: $mailer, email: $email, mail: $mail)) === 0);
	}//end accepted()
}//end class
