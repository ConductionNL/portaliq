<?php

/**
 * ThreadSummary: unread count and last message of a thread, for one reader.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Messaging
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Messaging;

use OCA\Portaliq\Service\Messaging\GuardianMessagingLeafInterface;
use OCA\Portaliq\Service\Messaging\ThreadSummary;
use PHPUnit\Framework\TestCase;

/**
 * The thread summary.
 *
 * @covers \OCA\Portaliq\Service\Messaging\ThreadSummary
 */
class ThreadSummaryTest extends TestCase {
	/**
	 * A summary over the given messages, asserting the leaf is asked for the right thread.
	 *
	 * @param array<int, array<string, mixed>>|null $messages The leaf's answer.
	 * @param string                                $threadId The thread id expected.
	 * @param bool                                  $isStaff  Whether the reader is staff.
	 *
	 * @return ThreadSummary
	 */
	private function summary(?array $messages, string $threadId='t-1', bool $isStaff=false): ThreadSummary {
		$leaf = $this->createMock(GuardianMessagingLeafInterface::class);
		$leaf->expects(self::once())
			->method('listMessages')
			->with($threadId, 'me', $isStaff)
			->willReturn($messages);

		return new ThreadSummary(messaging: $leaf);
	}//end summary()

	/**
	 * No messages (or a refused read) gives an empty summary.
	 *
	 * @return void
	 */
	public function testNoMessagesGiveAnEmptySummary(): void {
		self::assertSame(
			['unread' => 0, 'lastBody' => '', 'lastSentAt' => '', 'lastFromMe' => false],
			$this->summary(messages: null)->summaryOf(thread: ['id' => 't-1'], readerRef: 'me', isStaff: false)
		);
	}//end testNoMessagesGiveAnEmptySummary()

	/**
	 * Unread counts only others' messages the reader has not read; the latest message wins.
	 *
	 * @return void
	 */
	public function testUnreadAndTheLatestMessageAreSummarised(): void {
		$messages = [
			['senderRef' => 'them', 'body' => 'old', 'sentAt' => '2026-01-01T10:00:00Z', 'readBy' => ['me']],
			['senderRef' => 'them', 'body' => 'newest', 'sentAt' => '2026-01-03T10:00:00Z'],
			['senderRef' => 'me', 'body' => 'mine', 'sentAt' => '2026-01-02T10:00:00Z'],
			['senderRef' => 'them', 'body' => 'middle', 'sentAt' => '2026-01-02T11:00:00Z', 'readBy' => ['other']],
		];

		self::assertSame(
			['unread' => 2, 'lastBody' => 'newest', 'lastSentAt' => '2026-01-03T10:00:00Z', 'lastFromMe' => false],
			$this->summary(messages: $messages, isStaff: true)->summaryOf(thread: ['id' => 't-1'], readerRef: 'me', isStaff: true)
		);
	}//end testUnreadAndTheLatestMessageAreSummarised()

	/**
	 * The reader's own latest message is marked as theirs and not counted unread.
	 *
	 * @return void
	 */
	public function testTheReadersOwnLastMessageIsMarked(): void {
		$summary = $this->summary(messages: [['senderRef' => 'me', 'body' => 'hi', 'sentAt' => '2026-01-01']])
			->summaryOf(thread: ['id' => 't-1'], readerRef: 'me', isStaff: false);

		self::assertSame(0, $summary['unread']);
		self::assertTrue($summary['lastFromMe']);
		self::assertSame('hi', $summary['lastBody']);
	}//end testTheReadersOwnLastMessageIsMarked()

	/**
	 * The thread id falls back from id to uuid to @self.id to empty.
	 *
	 * @return void
	 */
	public function testTheThreadIdFallsBack(): void {
		self::assertSame('a', ThreadSummary::idOf(thread: ['id' => 'a', 'uuid' => 'b']));
		self::assertSame('b', ThreadSummary::idOf(thread: ['uuid' => 'b', '@self' => ['id' => 'c']]));
		self::assertSame('c', ThreadSummary::idOf(thread: ['@self' => ['id' => 'c']]));
		self::assertSame('', ThreadSummary::idOf(thread: []));
	}//end testTheThreadIdFallsBack()
}//end class
