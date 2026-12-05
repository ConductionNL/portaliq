<?php

/**
 * Which channels a notice goes out on, and the push itself
 * (inbox-notifications-and-preferences, REQ-NAP-007).
 *
 * A resident chooses per kind of notice and per channel. Two kinds:
 * `case.updated` for every change rule, `message.created` for a new message.
 * A missing choice means on. The inbox message itself is not a choice; the
 * account-wide e-mail opt-out is checked by the dispatch job, before this.
 *
 * A push goes out only when the resident registered a device and the bound
 * transport really delivers, through PushDeliveryService, which honours
 * their quiet hours.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Notifications
 *
 * @author    Conduction Development Team <dev@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Notifications;

use OCA\Portaliq\Kernel\Contracts\NotificationChannelsInterface;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use Throwable;

/**
 * Reads the resident's choices and sends the push.
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
 */
class NotificationChannels implements NotificationChannelsInterface {

	/**
	 * The kind every change rule counts as.
	 *
	 * @var string
	 */
	public const KIND_CASE_UPDATED = 'case.updated';

	/**
	 * The kind a new message counts as.
	 *
	 * @var string
	 */
	public const KIND_MESSAGE_CREATED = 'message.created';

	/**
	 * The kind news counts as: off until the resident switches it on.
	 *
	 * @var string
	 */
	public const KIND_NEWS = 'news';

	/**
	 * A rule key of the news kind: an app's key whose last part is `news`.
	 *
	 * @var string
	 */
	private const NEWS_RULE_PATTERN = '/^[a-z][a-z0-9_-]*\.(?:[A-Za-z0-9_-]+\.)*news$/';

	/**
	 * Wire the channels. Without a push service or a reader, no push is sent.
	 *
	 * @param PushDeliveryService|null $push   Sends the web push.
	 * @param ScopedCollectionReaderInterface|null  $reader Reads the resident's devices.
	 */
	public function __construct(
		private readonly ?PushDeliveryService $push = null,
		private readonly ?ScopedCollectionReaderInterface $reader = null,
	) {
	}//end __construct()

	/**
	 * The record a change rule is about, from the job argument, or [].
	 *
	 * @param array<string, mixed> $argument The job argument.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-notification-leads-to-the-record-req-nap-005
	 */
	public function record(array $argument): array {
		$record = ($argument['record'] ?? null);
		if (is_array($record) === false || (string)($record['id'] ?? '') === '') {
			return [];
		}

		return [
			'app' => (string)($record['app'] ?? ''),
			'collection' => (string)($record['collection'] ?? ''),
			'id' => (string)$record['id'],
			'label' => (string)($record['label'] ?? ''),
		];
	}//end record()

	/**
	 * The kind of a notice: a notice about a record is a case change.
	 *
	 * @param array<string, string> $record The record, or [].
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
	 */
	public function kindOf(array $record): string {
		if ($record !== []) {
			return self::KIND_CASE_UPDATED;
		}

		return self::KIND_MESSAGE_CREATED;
	}//end kindOf()

	/**
	 * The kind of a notice from its rule key and record: a news rule is news
	 * whatever record it points at, else as {@see kindOf()}.
	 *
	 * @param string                $ruleKey The rule key.
	 * @param array<string, string> $record  The record, or [].
	 *
	 * @return string
	 *
	 * @spec openspec/changes/a-resident-opts-in-to-news/specs/portal-notifications-and-preferences/spec.md#requirement-news-reaches-a-resident-only-after-they-opt-in-req-nap-014
	 */
	public function kindOfRule(string $ruleKey, array $record): string {
		if (self::isNewsRule(ruleKey: $ruleKey) === true) {
			return self::KIND_NEWS;
		}

		return $this->kindOf(record: $record);
	}//end kindOfRule()

	/**
	 * Whether a rule key is of the news kind (`<app>.news`, `<app>.<x>.news`).
	 *
	 * @param string $ruleKey The rule key.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/a-resident-opts-in-to-news/specs/portal-notifications-and-preferences/spec.md#requirement-news-reaches-a-resident-only-after-they-opt-in-req-nap-014
	 */
	public static function isNewsRule(string $ruleKey): bool {
		return preg_match(self::NEWS_RULE_PATTERN, $ruleKey) === 1;
	}//end isNewsRule()

	/**
	 * Whether a kind is on when the resident made no choice: every kind but
	 * news, which a resident opts in to.
	 *
	 * @param string $kind The kind.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/a-resident-opts-in-to-news/specs/portal-notifications-and-preferences/spec.md#requirement-news-reaches-a-resident-only-after-they-opt-in-req-nap-014
	 */
	public static function onByDefault(string $kind): bool {
		return $kind !== self::KIND_NEWS;
	}//end onByDefault()

	/**
	 * Whether the account wants this kind on this channel. A missing choice
	 * means on, except for news. Push is never wanted while the bound transport cannot put a
	 * push on a device: the attempt would be logged as sent for nothing.
	 *
	 * @param array<string, mixed> $account The account.
	 * @param string               $kind    The kind.
	 * @param string               $channel The channel.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
	 */
	public function wants(array $account, string $kind, string $channel): bool {
		if ($channel === self::CHANNEL_PUSH && $this->pushAvailable() === false) {
			return false;
		}

		// The account-wide e-mail opt-out (notification-preferences-per-role)
		// switches e-mail off for every kind; a kind's choice can only switch
		// it off further.
		$accountWide = ($account['notificationChannels'] ?? null);
		if ($channel === self::CHANNEL_EMAIL && is_array($accountWide) === true && ($accountWide[self::CHANNEL_EMAIL] ?? true) === false) {
			return false;
		}

		$preferences = ($account['notificationPreferences'] ?? null);
		if (is_array($preferences) === false) {
			$preferences = [];
		}

		return $this->chosen(choices: ($preferences[$kind] ?? null), kind: $kind, channel: $channel);
	}//end wants()

	/**
	 * One stored choice: a missing one is the kind's default, and only a
	 * stored `true` switches news on.
	 *
	 * @param mixed  $choices The stored choices for the kind.
	 * @param string $kind    The kind.
	 * @param string $channel The channel.
	 *
	 * @return bool
	 */
	private function chosen(mixed $choices, string $kind, string $channel): bool {
		$default = self::onByDefault(kind: $kind);
		if (is_array($choices) === false || array_key_exists($channel, $choices) === false) {
			return $default;
		}

		if ($default === false) {
			return $choices[$channel] === true;
		}

		return $choices[$channel] !== false;
	}//end chosen()

	/**
	 * Whether a push can reach a device at all: a push service and a reader
	 * are wired, and the bound transport really delivers.
	 *
	 * @return bool
	 */
	private function pushAvailable(): bool {
		return $this->push !== null && $this->reader !== null && $this->push->canDeliver() === true;
	}//end pushAvailable()

	/**
	 * Send a push to the resident's devices.
	 *
	 * @param string $subjectRef The resident.
	 * @param string $title      The title.
	 * @param string $body       The body.
	 *
	 * @return string|null Null when no device is registered (nothing to log),
	 *                     else `sent` (delivered, or queued for after quiet
	 *                     hours) or `failed`.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
	 */
	public function push(string $subjectRef, string $title, string $body): ?string {
		if ($this->push === null || $this->reader === null) {
			return null;
		}

		if ($this->hasDevice(subjectRef: $subjectRef) === false) {
			return null;
		}

		try {
			$delivered = $this->push->deliver(subjectRef: $subjectRef, title: $title, body: $body);
		} catch (Throwable $e) {
			$delivered = false;
		}

		if ($delivered === true) {
			return 'sent';
		}

		return 'failed';
	}//end push()

	/**
	 * Every kind and channel the resident chooses, with a stored `false` kept
	 * and anything else on; news is on only when stored `true`.
	 *
	 * @param mixed $stored The stored `notificationPreferences`.
	 *
	 * @return array<string, array<string, bool>>
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
	 */
	public function preferences(mixed $stored): array {
		if (is_array($stored) === false) {
			$stored = [];
		}

		$complete = [];
		foreach ([self::KIND_CASE_UPDATED, self::KIND_MESSAGE_CREATED, self::KIND_NEWS] as $kind) {
			foreach ([self::CHANNEL_EMAIL, self::CHANNEL_PUSH] as $channel) {
				$complete[$kind][$channel] = $this->chosen(choices: ($stored[$kind] ?? null), kind: $kind, channel: $channel);
			}
		}

		// The government message box (inbox-berichtenbox-channel) is one
		// choice, not a kind: kept only once the resident made it.
		if (is_array(($stored[MessageBoxChannel::CHANNEL] ?? null)) === true) {
			$complete[MessageBoxChannel::CHANNEL] = ['enabled' => ($stored[MessageBoxChannel::CHANNEL]['enabled'] ?? true) !== false];
		}

		return $complete;
	}//end preferences()

	/**
	 * The stored choices with the asked ones applied: only the known kinds and
	 * channels, and only boolean values.
	 *
	 * @param mixed                $stored The stored `notificationPreferences`.
	 * @param array<string, mixed> $asked  The choices sent.
	 *
	 * @return array<string, array<string, bool>>
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
	 */
	public function merged(mixed $stored, array $asked): array {
		$preferences = $this->preferences(stored: $stored);
		foreach ($preferences as $kind => $choices) {
			foreach (array_keys($choices) as $channel) {
				$value = ($asked[$kind][$channel] ?? null);
				if (is_bool($value) === true) {
					$preferences[$kind][$channel] = $value;
				}
			}
		}

		$enabled = ($asked[MessageBoxChannel::CHANNEL]['enabled'] ?? null);
		if (is_bool($enabled) === true) {
			$preferences[MessageBoxChannel::CHANNEL] = ['enabled' => $enabled];
		}

		return $preferences;
	}//end merged()

	/**
	 * Whether the resident registered a device for push.
	 *
	 * @param string $subjectRef The resident.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-choices-live-on-the-inbox-page-req-nap-008
	 */
	public function hasDevice(string $subjectRef): bool {
		if ($this->reader === null) {
			return false;
		}

		return $this->reader->readCollection(
			register: 'portaliq',
			schema: 'pushSubscription',
			scopeField: 'subjectRef',
			subjectRef: $subjectRef,
			organisation: '',
			limit: 1
		) !== [];
	}//end hasDevice()

	/**
	 * Whether push is a choice to offer this resident: a push can reach a
	 * device at all, and the resident registered one. While only the interim
	 * logging transport is bound this is false, so the settings screen does
	 * not offer a channel that delivers nothing.
	 *
	 * @param string $subjectRef The resident.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-choices-live-on-the-inbox-page-req-nap-008
	 */
	public function offersPush(string $subjectRef): bool {
		return $this->pushAvailable() === true && $this->hasDevice(subjectRef: $subjectRef) === true;
	}//end offersPush()
}//end class
