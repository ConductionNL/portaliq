<?php

/**
 * Portaliq Account Export
 *
 * A resident's "download everything we hold about you" (board
 * zuidwaard/PtAccount): packs the screen rows the controller read, keeps the
 * zip under a one-time token and mails the account a link to the site.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Export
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

namespace OCA\Portaliq\Service\Export;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\AccountExportInterface;
use OCA\Portaliq\Service\Mail\MailLog;
use OCA\Portaliq\Service\Mail\MailSite;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalDeepLinkBuilder;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\L10N\IFactory;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The export request and the one-time download.
 *
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */
class AccountExport implements AccountExportInterface {

	/**
	 * The mail log's template key.
	 *
	 * @var string
	 */
	public const TEMPLATE_KEY = 'account-export';

	/**
	 * Constructor.
	 *
	 * @param AccountExportStore    $store       The zips and the last-asked marks.
	 * @param AccountExportArchive  $archive     Packs the zip.
	 * @param PortalAccountService  $accounts    The account's address.
	 * @param IMailer               $mailer      Sends the link.
	 * @param IFactory              $l10nFactory The mail's language.
	 * @param PortalDeepLinkBuilder $deepLinks   The site's address.
	 * @param MailSite              $site        The serving portal's name and language.
	 * @param ITimeFactory          $time        The clock.
	 * @param LoggerInterface       $logger      Records a failure, never the subject.
	 * @param MailLog|null          $mailLog     The mail log, when present.
	 */
	public function __construct(
		private readonly AccountExportStore $store,
		private readonly AccountExportArchive $archive,
		private readonly PortalAccountService $accounts,
		private readonly IMailer $mailer,
		private readonly IFactory $l10nFactory,
		private readonly PortalDeepLinkBuilder $deepLinks,
		private readonly MailSite $site,
		private readonly ITimeFactory $time,
		private readonly LoggerInterface $logger,
		private readonly ?MailLog $mailLog=null,
	) {
	}//end __construct()

	/**
	 * Whether the subject asked less than an hour ago.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	public function tooSoon(array $subject): bool {
		return $this->store->askedRecently(subjectRef: (string)($subject['subjectRef'] ?? ''), now: $this->time->getTime());
	}//end tooSoon()

	/**
	 * Pack the parts as one zip, keep it under a one-time token and mail the link.
	 *
	 * @param array<string, mixed>                                                            $subject The resolved subject.
	 * @param array<int, array{app: string, collection: string, title: string, rows: array}> $parts   The collections and their screen rows.
	 *
	 * @return string One of the interface's constants.
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	public function request(array $subject, array $parts): string {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		$now        = $this->time->getTime();
		if ($subjectRef === '') {
			return self::FAILED;
		}

		if ($this->store->askedRecently(subjectRef: $subjectRef, now: $now) === true) {
			return self::TOO_SOON;
		}

		$email = $this->address(subjectRef: $subjectRef);
		if ($email === '') {
			return self::NO_ADDRESS;
		}

		try {
			$zip   = $this->archive->build(parts: $parts, generatedAt: gmdate('c', $now));
			$token = $this->store->put(subjectRef: $subjectRef, zip: $zip, now: $now);
			$this->store->markAsked(subjectRef: $subjectRef, now: $now);
			if ($this->mail(email: $email, organisation: (string)($subject['organisation'] ?? ''), token: $token) === false) {
				return self::FAILED;
			}
		} catch (Throwable $failure) {
			$this->logger->warning('Portaliq: account export not made', ['exception' => get_class($failure), 'message' => $failure->getMessage()]);
			return self::FAILED;
		}

		return self::SENT;
	}//end request()

	/**
	 * The zip once, for the subject who asked, or null.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string               $token   The token from the link.
	 *
	 * @return string|null The zip's bytes.
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	public function take(array $subject, string $token): ?string {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		if ($subjectRef === '') {
			return null;
		}

		return $this->store->take(subjectRef: $subjectRef, token: $token, now: $this->time->getTime());
	}//end take()

	/**
	 * The account's e-mail address, or '' (withdrawn account, none, invalid).
	 *
	 * @param string $subjectRef The subject.
	 *
	 * @return string
	 */
	private function address(string $subjectRef): string {
		$account = $this->accounts->findBySubjectRef(subjectRef: $subjectRef);
		if (($account['status'] ?? '') === PortalAccountService::STATUS_VOID) {
			return '';
		}

		$email = trim((string)($account['email'] ?? ''));
		if ($email === '' || $this->mailer->validateMailAddress($email) === false) {
			return '';
		}

		return $email;
	}//end address()

	/**
	 * Mail the link to the site that saves the zip.
	 *
	 * @param string $email        The address.
	 * @param string $organisation The tenant.
	 * @param string $token        The token.
	 *
	 * @return bool Whether the mail went out.
	 */
	private function mail(string $email, string $organisation, string $token): bool {
		$portal = $this->site->portal(organisation: $organisation);
		$name   = $this->site->name(portal: $portal, organisation: $organisation);
		$slug   = trim((string)($portal['slug'] ?? ''));
		$link   = $this->deepLinks->forSite(portalSlug: $slug, organisation: $organisation) . '#download=' . $token;
		$l10n   = $this->l10nFactory->get(AppIdentity::APP_ID, $this->site->language(portal: $portal));

		$mail = $this->mailer->createEMailTemplate('portaliq.account.export', []);
		$mail->setSubject($l10n->t('Your data from %1$s', [$name]));
		$mail->addHeader();
		$mail->addHeading($l10n->t('Your data is ready'));
		$body = $l10n->t('You asked %1$s for everything it holds about you. Open the link and sign in: your browser saves one zip file.', [$name]);
		$mail->addBodyText($body);
		$mail->addBodyText($l10n->t('The link works once, for 7 days, and only when you are signed in.'));
		$mail->addBodyButton($l10n->t('Download your data'), $link);
		$mail->addFooter();

		$message = $this->mailer->createMessage();
		$message->setTo([$email]);
		$message->useTemplate($mail);
		$sent = (count($this->mailer->send($message)) === 0);
		$status = 'failed';
		if ($sent === true) {
			$status = 'delivered';
		}

		$this->mailLog?->record(portal: $slug, templateKey: self::TEMPLATE_KEY, email: $email, status: $status);

		return $sent;
	}//end mail()
}//end class
