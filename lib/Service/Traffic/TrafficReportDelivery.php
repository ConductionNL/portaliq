<?php

/**
 * Portaliq Traffic Report Delivery.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Service
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-scheduled-report-must-be-sent-once-per-period
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Traffic;

use Closure;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\TrafficReportDeliveryInterface;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUserManager;
use OCP\L10N\IFactory;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use OCP\Notification\IManager as INotificationManager;
use OCP\Notification\INotification;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Hands a rendered report or a fired alert to its recipients.
 *
 * A recipient is a Nextcloud user id or an e-mail address. A user gets a
 * Nextcloud notification AND a mail to the address on their account (or
 * only the notification, when they have none); an address gets a mail.
 * Every failure is caught and logged per recipient: one bounced address
 * must not cost the others their report, and the job that called this
 * has already recorded the period as done.
 *
 * The mail carries numbers, never a visitor. The notification carries the
 * report's or the alert's name and a link to the Traffic page; the
 * Notifier renders it.
 *
 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-scheduled-report-must-be-sent-once-per-period
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- delivery is where the
 * mailer, the user directory, the notification manager, the URL generator
 * and the language factory meet; that is what it is for.
 */
class TrafficReportDelivery implements TrafficReportDeliveryInterface {

	/**
	 * Constructor.
	 *
	 * @param IMailer              $mailer        Sends the mail.
	 * @param IUserManager         $users         Resolves a user id to an address.
	 * @param INotificationManager $notifications Creates the in-app notification.
	 * @param IURLGenerator        $urls          Links to the Traffic page.
	 * @param IFactory             $l10n          The recipient's language.
	 * @param ITimeFactory         $time          The clock.
	 * @param TrafficReportMail    $mail          Renders the words.
	 * @param LoggerInterface      $logger        The logger.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly IMailer $mailer,
		private readonly IUserManager $users,
		private readonly INotificationManager $notifications,
		private readonly IURLGenerator $urls,
		private readonly IFactory $l10n,
		private readonly ITimeFactory $time,
		private readonly TrafficReportMail $mail,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Deliver a report to its recipients.
	 *
	 * @param array<string, mixed> $portal   The portal record.
	 * @param array<string, mixed> $report   The resolved report.
	 * @param array<string, mixed> $period   The period.
	 * @param array<string, mixed> $current  The period's folded numbers.
	 * @param array<string, mixed> $previous The previous period's folded numbers.
	 *
	 * @return int How many deliveries succeeded (mails and notifications).
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-scheduled-report-must-be-sent-once-per-period
	 */
	public function sendReport(array $portal, array $report, array $period, array $current, array $previous): int {
		$context = compact('portal', 'report', 'period', 'current', 'previous');

		return $this->deliver(
			recipients: (array)$report['recipients'],
			compose: fn (IL10N $l): array => $this->reportMessage(l: $l, context: $context)
		);
	}//end sendReport()

	/**
	 * Deliver a fired alert to its recipients.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 * @param array<string, mixed> $alert  The resolved alert.
	 * @param array<string, mixed> $period The period.
	 * @param float                $value  The metric's value.
	 * @param float|null           $change The percent change, when the comparison is one.
	 *
	 * @return int How many deliveries succeeded.
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-an-alert-must-fire-once-per-period
	 */
	public function sendAlert(array $portal, array $alert, array $period, float $value, ?float $change): int {
		$context = compact('portal', 'alert', 'period', 'value', 'change');

		return $this->deliver(
			recipients: (array)$alert['recipients'],
			compose: fn (IL10N $l): array => $this->alertMessage(l: $l, context: $context)
		);
	}//end sendAlert()

	/**
	 * A report's message in one recipient's language.
	 *
	 * @param IL10N                $l       The recipient's language.
	 * @param array<string, mixed> $context The portal, report, period, current and previous numbers.
	 *
	 * @return array<string, mixed> The composed message.
	 */
	private function reportMessage(IL10N $l, array $context): array {
		['portal' => $portal, 'report' => $report, 'period' => $period] = $context;

		return [
			'notifySubject' => self::SUBJECT_REPORT,
			'parameters' => [
				'name' => (string)$report['name'],
				'portal' => (string)($portal['title'] ?? $portal['slug'] ?? ''),
				'span' => $period['from'] . ' / ' . $period['to'],
			],
			'objectId' => (string)($portal['slug'] ?? '') . ':' . (string)$report['id'] . ':' . (string)$period['key'],
			'subject' => $this->mail->subject(l: $l, portal: $portal, report: $report, period: $period),
			'sections' => $this->mail->sections(l: $l, report: $report, period: $period, current: $context['current'], previous: $context['previous']),
			'linkText' => $l->t('Open the Traffic page'),
		];
	}//end reportMessage()

	/**
	 * An alert's message in one recipient's language.
	 *
	 * @param IL10N                $l       The recipient's language.
	 * @param array<string, mixed> $context The portal, alert, period, value and change.
	 *
	 * @return array<string, mixed> The composed message.
	 */
	private function alertMessage(IL10N $l, array $context): array {
		['portal' => $portal, 'alert' => $alert, 'period' => $period] = $context;
		$portalName = (string)($portal['title'] ?? $portal['slug'] ?? '');
		$line = $this->alertLine(l: $l, alert: $alert, value: $context['value'], change: $context['change']);
		$subject = $l->t('Traffic alert: %1$s (%2$s)', [(string)$alert['name'], $portalName]);

		return [
			'notifySubject' => self::SUBJECT_ALERT,
			'parameters' => ['name' => (string)$alert['name'], 'portal' => $portalName, 'line' => $line],
			'objectId' => (string)($portal['slug'] ?? '') . ':' . (string)$alert['id'] . ':' . (string)$period['key'],
			'subject' => $subject,
			'sections' => [['heading' => $subject, 'lines' => [$line, $l->t('Period: %1$s to %2$s.', [(string)$period['from'], (string)$period['to']])]]],
			'linkText' => $l->t('Open the Traffic page'),
		];
	}//end alertMessage()

	/**
	 * Hand one composed message to every recipient: a notification to a user, a mail to an address.
	 *
	 * @param array<mixed>                                  $recipients User ids and e-mail addresses.
	 * @param Closure(IL10N): array<string, mixed>          $compose    The message, in the recipient's language.
	 *
	 * @return int How many deliveries succeeded (mails and notifications).
	 */
	private function deliver(array $recipients, Closure $compose): int {
		$done = 0;
		foreach ($recipients as $recipient) {
			$userId = $this->userId(recipient: (string)$recipient);
			$message = $compose($this->l10n->get(AppIdentity::APP_ID, $this->language(userId: $userId)));
			if ($userId !== '') {
				$done += (int)$this->notify(userId: $userId, message: $message);
			}

			$address = $this->address(recipient: (string)$recipient, userId: $userId);
			if ($address !== '') {
				$done += (int)$this->sendMail(address: $address, message: $message);
			}
		}

		return $done;
	}//end deliver()

	/**
	 * What an alert says: the metric, its value, the threshold.
	 *
	 * @param \OCP\IL10N           $l      The language.
	 * @param array<string, mixed> $alert  The alert.
	 * @param float                $value  The value.
	 * @param float|null           $change The percent change.
	 *
	 * @return string The line.
	 */
	private function alertLine(\OCP\IL10N $l, array $alert, float $value, ?float $change): string {
		$metric = (string)$alert['metric'];
		$threshold = (string)(float)$alert['threshold'];
		if ((string)$alert['comparison'] === 'changeAbove') {
			return $l->t('%1$s changed by %2$s%% against the previous period (threshold %3$s%%).', [$metric, (string)($change ?? 0), $threshold]);
		}

		if ((string)$alert['comparison'] === 'below') {
			return $l->t('%1$s was %2$s, below the threshold of %3$s.', [$metric, (string)$value, $threshold]);
		}

		return $l->t('%1$s reached %2$s, above the threshold of %3$s.', [$metric, (string)$value, $threshold]);
	}

	/**
	 * A recipient as a user id, or '' when it is not a known user.
	 *
	 * @param string $recipient The recipient.
	 *
	 * @return string The user id.
	 */
	private function userId(string $recipient): string {
		if (str_contains($recipient, '@') === true) {
			return '';
		}

		if ($this->users->get($recipient) === null) {
			return '';
		}

		return $recipient;
	}

	/**
	 * The address to mail: the recipient itself when it is one, else the
	 * user's account address.
	 *
	 * @param string $recipient The recipient.
	 * @param string $userId    The resolved user id, or ''.
	 *
	 * @return string The address, or ''.
	 */
	private function address(string $recipient, string $userId): string {
		$address = $recipient;
		if ($userId !== '') {
			$user = $this->users->get($userId);
			$address = trim((string)($user?->getEMailAddress() ?? ''));
		}

		if ($address === '' || $this->mailer->validateMailAddress($address) === false) {
			return '';
		}

		return $address;
	}

	/**
	 * A user's language, or the instance default.
	 *
	 * @param string $userId The user id, or ''.
	 *
	 * @return string|null The language code.
	 */
	private function language(string $userId): ?string {
		if ($userId === '') {
			return null;
		}

		$language = $this->l10n->getUserLanguage($this->users->get($userId));
		if ($language === '') {
			return null;
		}

		return $language;
	}

	/**
	 * The Traffic page, absolute.
	 *
	 * @return string The URL.
	 */
	private function trafficLink(): string {
		return $this->urls->getAbsoluteURL($this->urls->linkToRoute('portaliq.dashboard.catchAll', ['path' => 'traffic']));
	}

	/**
	 * Send one mail, HTML and plain, never throwing.
	 *
	 * @param string               $address The address.
	 * @param array<string, mixed> $message The composed message: subject, sections and linkText.
	 *
	 * @return bool True when sent.
	 */
	private function sendMail(string $address, array $message): bool {
		try {
			if ($this->mailer->send($this->mailMessage(address: $address, message: $message)) !== []) {
				$this->logger->warning('Portaliq: traffic report mail not delivered', ['address' => $address]);

				return false;
			}

			return true;
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: traffic report mail failed', ['address' => $address, 'reason' => $e->getMessage()]);

			return false;
		}
	}//end sendMail()

	/**
	 * The mail to one address: HTML and plain bodies with the Traffic page button.
	 *
	 * @param string               $address The address.
	 * @param array<string, mixed> $message The composed message: subject, sections and linkText.
	 *
	 * @return IMessage The mail, not yet sent.
	 */
	private function mailMessage(string $address, array $message): IMessage {
		$link = $this->trafficLink();
		$mail = $this->mailer->createMessage();
		$mail->setSubject($message['subject']);
		$mail->setTo([$address]);
		$mail->setHtmlBody($this->html(message: $message, link: $link));
		$mail->setPlainBody($this->mail->plain(sections: $message['sections'], link: $link, linkText: $message['linkText']));

		return $mail;
	}//end mailMessage()

	/**
	 * The HTML body of a mail: a heading and the lines of each section, then the button.
	 *
	 * @param array<string, mixed> $message The composed message: subject, sections and linkText.
	 * @param string               $link    The Traffic page.
	 *
	 * @return string The rendered HTML.
	 */
	private function html(array $message, string $link): string {
		$template = $this->mailer->createEMailTemplate('portaliq.TrafficReport', []);
		$template->setSubject($message['subject']);
		$template->addHeader();
		foreach ($message['sections'] as $section) {
			$template->addHeading($section['heading']);
			$template->addBodyText(implode("\n", $section['lines']), implode("\n", $section['lines']));
		}

		$template->addBodyButton($message['linkText'], $link);
		$template->addFooter();

		return $template->renderHtml();
	}//end html()

	/**
	 * Create one in-app notification, never throwing.
	 *
	 * @param string               $userId  The user.
	 * @param array<string, mixed> $message The composed message: notifySubject, the parameters the
	 *                                      Notifier renders, and the objectId it is about.
	 *
	 * @return bool True when created.
	 */
	private function notify(string $userId, array $message): bool {
		try {
			$this->notifications->notify($this->notification(userId: $userId, message: $message));

			return true;
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: traffic notification failed', ['user' => $userId, 'reason' => $e->getMessage()]);

			return false;
		}
	}//end notify()

	/**
	 * The in-app notification for one user, not yet handed to the manager.
	 *
	 * @param string               $userId  The user.
	 * @param array<string, mixed> $message The composed message.
	 *
	 * @return INotification The notification.
	 */
	private function notification(string $userId, array $message): INotification {
		$notification = $this->notifications->createNotification();
		$notification->setApp(AppIdentity::APP_ID)
			->setUser($userId)
			->setDateTime($this->time->getDateTime())
			->setObject('traffic', mb_substr($message['objectId'], 0, 64))
			->setSubject($message['notifySubject'], $message['parameters'])
			->setLink($this->trafficLink());

		return $notification;
	}//end notification()
}
