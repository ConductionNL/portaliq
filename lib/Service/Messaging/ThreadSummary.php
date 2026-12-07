<?php

/**
 * Thread Summary
 *
 * What a thread list shows of one thread for one reader: how many messages
 * that reader has not read yet, and the newest message. Shared by the
 * resident's and the staff member's thread lists, so both count the same way.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Messaging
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
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Messaging;

/**
 * Counts a thread's unread messages and finds its newest one, for one reader.
 *
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
 */
class ThreadSummary {
	/**
	 * Constructor.
	 *
	 * @param GuardianMessagingLeafInterface $messaging Reads the thread's messages for the reader.
	 */
	public function __construct(
		private readonly GuardianMessagingLeafInterface $messaging,
	) {
	}//end __construct()

	/**
	 * A thread's newest message and how many messages the reader has not read
	 * and did not send.
	 *
	 * @param array<string, mixed> $thread    The thread.
	 * @param string               $readerRef The reader's own subjectRef.
	 * @param bool                 $isStaff   Whether the reader is a staff member.
	 *
	 * @return array{unread: int, lastBody: string, lastSentAt: string, lastFromMe: bool}
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
	 */
	public function summaryOf(array $thread, string $readerRef, bool $isStaff): array {
		$summary  = ['unread' => 0, 'lastBody' => '', 'lastSentAt' => '', 'lastFromMe' => false];
		$messages = $this->messaging->listMessages(threadId: self::idOf(thread: $thread), subjectRef: $readerRef, isStaff: $isStaff);
		foreach (($messages ?? []) as $message) {
			$fromMe = ((string)($message['senderRef'] ?? '') === $readerRef);
			if ($fromMe === false && in_array($readerRef, (array)($message['readBy'] ?? []), true) === false) {
				$summary['unread']++;
			}

			$sentAt = (string)($message['sentAt'] ?? '');
			if ($sentAt >= $summary['lastSentAt']) {
				$summary['lastBody']   = (string)($message['body'] ?? '');
				$summary['lastSentAt'] = $sentAt;
				$summary['lastFromMe'] = $fromMe;
			}
		}

		return $summary;
	}//end summaryOf()

	/**
	 * A thread's id: `id`, `uuid` or the `@self` envelope's id.
	 *
	 * @param array<string, mixed> $thread The thread.
	 *
	 * @return string The id, or ''.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
	 */
	public static function idOf(array $thread): string {
		return (string)($thread['id'] ?? ($thread['uuid'] ?? ($thread['@self']['id'] ?? '')));
	}//end idOf()
}//end class
