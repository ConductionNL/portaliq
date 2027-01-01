<?php

/**
 * MessageStaffControllerTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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
 * @spec openspec/changes/guardian-direct-messages/design.md#api-design
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\MessageStaffController;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\Messaging\GuardianMessagingLeafInterface;
use OCA\Portaliq\Service\TeacherInboxService;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/guardian-direct-messages/design.md#api-design
 */
class MessageStaffControllerTest extends TestCase {

	private function controller(
		GuardianMessagingLeafInterface $messaging,
		string $staffUid = 'staff-leerkracht-5a',
		?TeacherInboxService $inboxService = null,
		?PortalAccountServiceInterface $accounts = null,
	): MessageStaffController {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn($staffUid);

		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);

		return new MessageStaffController(
			$this->createMock(IRequest::class),
			$userSession,
			$messaging,
			$inboxService ?? $this->createMock(TeacherInboxService::class),
			$accounts
		);
	}//end controller()

	public function testInboxReturnsTheServicesOwnBucketedResult(): void {
		$inboxService = $this->createMock(TeacherInboxService::class);
		$inboxService->expects($this->once())->method('inboxFor')->with('staff-leerkracht-5a')->willReturn(['groep-5a' => [['id' => 't1']]]);

		$response = $this->controller($this->createMock(GuardianMessagingLeafInterface::class), inboxService: $inboxService)->inbox();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['groep-5a' => [['id' => 't1']]], $response->getData());
	}//end testInboxReturnsTheServicesOwnBucketedResult()

	public function testInboxRefusesAnUnauthenticatedCaller(): void {
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn(null);
		$controller = new MessageStaffController(
			$this->createMock(IRequest::class),
			$userSession,
			$this->createMock(GuardianMessagingLeafInterface::class),
			$this->createMock(TeacherInboxService::class)
		);

		$this->expectException(\OCP\AppFramework\OCS\OCSForbiddenException::class);
		$controller->inbox();
	}//end testInboxRefusesAnUnauthenticatedCaller()

	public function testCreateGroupThreadRefusesAnUnauthenticatedCaller(): void {
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn(null);
		$controller = new MessageStaffController(
			$this->createMock(IRequest::class),
			$userSession,
			$this->createMock(GuardianMessagingLeafInterface::class),
			$this->createMock(TeacherInboxService::class)
		);

		$this->expectException(\OCP\AppFramework\OCS\OCSForbiddenException::class);
		$controller->createGroupThread('groep-5a');
	}//end testCreateGroupThreadRefusesAnUnauthenticatedCaller()

	public function testCreateGroupThreadReturns403WhenRefused(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('createThread')->willReturn(null);

		$response = $this->controller($messaging)->createGroupThread('groep-4c');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
	}//end testCreateGroupThreadReturns403WhenRefused()

	public function testCreateGroupThreadReturnsTheIdOnSuccess(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->expects($this->once())->method('createThread')->with('group', [], 'groep-5a', 'staff-leerkracht-5a')->willReturn('thread-1');

		$response = $this->controller($messaging)->createGroupThread('groep-5a');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('thread-1', $response->getData()['id']);
	}//end testCreateGroupThreadReturnsTheIdOnSuccess()

	/**
	 * Meester Daan's threads, as the leaf answers them for him: Fatima's about
	 * Vera (two unread after his reply), a group thread, and Mark's about
	 * Lotte (he answered last).
	 *
	 * @return GuardianMessagingLeafInterface
	 */
	private function daansThreads(): GuardianMessagingLeafInterface {
		$threads = [
			['id' => 't-lotte', 'kind' => 'direct', 'participantRefs' => ['mark', 'daan'], 'recordRef' => 'e-lotte', 'recordLabel' => 'Lotte, Groep 7', 'createdAt' => '2026-11-26T08:00:00+00:00'],
			['id' => 't-group', 'kind' => 'group', 'groupRef' => 'groep-7', 'createdBy' => 'daan', 'createdAt' => '2026-11-20T08:00:00+00:00'],
			['id' => 't-vera', 'kind' => 'direct', 'participantRefs' => ['fatima', 'daan'], 'recordRef' => 'e-412', 'recordLabel' => 'Vera, Groep 7', 'recordUrl' => '/apps/learniq/#/enrolments/e-412', 'createdAt' => '2026-11-30T14:05:00+00:00'],
		];
		$messages = [
			't-vera' => [
				['senderRef' => 'fatima', 'body' => 'Vera komt dinsdag later.', 'sentAt' => '2026-11-30T14:05:00+00:00', 'readBy' => ['fatima', 'daan']],
				['senderRef' => 'daan', 'body' => 'Komt ze zelf?', 'sentAt' => '2026-11-30T16:40:00+00:00', 'readBy' => ['daan', 'fatima']],
				['senderRef' => 'fatima', 'body' => 'Ik breng haar zelf.', 'sentAt' => '2026-12-02T08:10:00+00:00', 'readBy' => ['fatima']],
				['senderRef' => 'fatima', 'body' => 'En alvast bedankt.', 'sentAt' => '2026-12-02T08:12:00+00:00', 'readBy' => ['fatima']],
			],
			't-lotte' => [
				['senderRef' => 'mark', 'body' => 'Haar bril?', 'sentAt' => '2026-12-01T09:00:00+00:00', 'readBy' => ['mark', 'daan']],
				['senderRef' => 'daan', 'body' => 'Ligt in de klas.', 'sentAt' => '2026-12-01T10:00:00+00:00', 'readBy' => ['daan']],
			],
			't-group' => [],
		];

		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('listThreads')->with('daan', true)->willReturn($threads);
		$messaging->method('listMessages')->willReturnCallback(static fn (string $threadId): ?array => $messages[$threadId] ?? null);

		return $messaging;
	}//end daansThreads()

	/**
	 * The accounts: Fatima has one, Mark has none.
	 *
	 * @return PortalAccountServiceInterface
	 */
	private function accounts(): PortalAccountServiceInterface {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('findBySubjectRef')->willReturnCallback(
			static fn (string $subjectRef): ?array => ($subjectRef === 'fatima' ? ['subjectRef' => 'fatima', 'displayName' => 'Fatima El-Amrani'] : null)
		);

		return $accounts;
	}//end accounts()

	/**
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
	 */
	public function testTheStaffThreadListNamesTheResidentTheRecordAndWhatIsUnread(): void {
		$threads = $this->controller($this->daansThreads(), 'daan', accounts: $this->accounts())->threads()->getData();

		$this->assertSame(['t-vera', 't-lotte', 't-group'], array_column($threads, 'id'), 'newest message first, a thread without messages by its start');

		$this->assertSame('Fatima El-Amrani', $threads[0]['residentName']);
		$this->assertSame('Vera, Groep 7', $threads[0]['recordLabel']);
		$this->assertSame('/apps/learniq/#/enrolments/e-412', $threads[0]['recordUrl']);
		$this->assertSame(
			['unread' => 2, 'lastBody' => 'En alvast bedankt.', 'lastSentAt' => '2026-12-02T08:12:00+00:00', 'lastFromMe' => false],
			$threads[0]['summary'],
			'his own message is never unread for him'
		);

		$this->assertSame('', $threads[1]['residentName'], 'a resident without an account has no name');
		$this->assertSame('', $threads[1]['recordUrl']);
		$this->assertSame(0, $threads[1]['summary']['unread']);
		$this->assertTrue($threads[1]['summary']['lastFromMe']);

		$this->assertSame('group', $threads[2]['kind'], 'a group thread is still listed');
		$this->assertSame(['', '', ''], [$threads[2]['residentName'], $threads[2]['recordLabel'], $threads[2]['recordUrl']]);
	}//end testTheStaffThreadListNamesTheResidentTheRecordAndWhatIsUnread()

	/**
	 * The list is what the leaf answers for the calling staff member, so a
	 * thread of another teacher, which the leaf does not answer, is absent.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
	 */
	public function testAThreadOfAnotherTeacherIsNotListed(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->expects($this->once())->method('listThreads')->with('daan', true)->willReturn([]);

		$this->assertSame([], $this->controller($messaging, 'daan', accounts: $this->accounts())->threads()->getData());
	}//end testAThreadOfAnotherTeacherIsNotListed()

	public function testThreadsRefusesAnUnauthenticatedCaller(): void {
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn(null);
		$controller = new MessageStaffController(
			$this->createMock(IRequest::class),
			$userSession,
			$this->createMock(GuardianMessagingLeafInterface::class),
			$this->createMock(TeacherInboxService::class)
		);

		$this->expectException(\OCP\AppFramework\OCS\OCSForbiddenException::class);
		$controller->threads();
	}//end testThreadsRefusesAnUnauthenticatedCaller()

	public function testMessagesReturns404WhenNotAParticipant(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('listMessages')->willReturn(null);

		$response = $this->controller($messaging)->messages('thread-1');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testMessagesReturns404WhenNotAParticipant()

	public function testPostUsesTheCallingStaffMembersOwnUid(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->expects($this->once())->method('postMessage')->with('thread-1', 'staff-leerkracht-5a', true, 'hi')->willReturn(true);

		$response = $this->controller($messaging)->post('thread-1', 'hi');

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
	}//end testPostUsesTheCallingStaffMembersOwnUid()

	public function testMarkReadReturns404WhenRefused(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('markThreadRead')->willReturn(false);

		$response = $this->controller($messaging)->markRead('thread-1');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testMarkReadReturns404WhenRefused()

	public function testTheResidentIsTheFirstParticipantWhoIsNotTheStaffMember(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('listThreads')->willReturn([
			['id' => 't-1', 'kind' => 'direct', 'participantRefs' => [42, '', 'daan', 'fatima'], 'createdAt' => '2026-11-26T08:00:00+00:00'],
		]);
		$messaging->method('listMessages')->willReturn([]);

		$threads = $this->controller($messaging, 'daan', accounts: $this->accounts())->threads()->getData();

		$this->assertSame('Fatima El-Amrani', $threads[0]['residentName']);
	}//end testTheResidentIsTheFirstParticipantWhoIsNotTheStaffMember()

	public function testMessagesAnswersTheThreadsMessages(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->expects($this->once())->method('listMessages')->with('thread-1', 'staff-leerkracht-5a', true)->willReturn([['body' => 'Hallo']]);

		$response = $this->controller($messaging)->messages('thread-1');

		$this->assertSame([Http::STATUS_OK, [['body' => 'Hallo']]], [$response->getStatus(), $response->getData()]);
	}//end testMessagesAnswersTheThreadsMessages()

	public function testAPostTheThreadRefusesIsNotFound(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('postMessage')->willReturn(false);

		$response = $this->controller($messaging)->post('thread-1', 'hi');

		$this->assertSame([Http::STATUS_NOT_FOUND, ['error' => 'not_found']], [$response->getStatus(), $response->getData()]);
	}//end testAPostTheThreadRefusesIsNotFound()

	public function testMarkReadAnswersNoContentWhenMarked(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->expects($this->once())->method('markThreadRead')->with('thread-1', 'staff-leerkracht-5a', true)->willReturn(true);

		$this->assertSame(Http::STATUS_NO_CONTENT, $this->controller($messaging)->markRead('thread-1')->getStatus());
	}//end testMarkReadAnswersNoContentWhenMarked()

	public function testChatThreadsListsIdAndATitleWithTheResidentAndTheRecord(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('listThreads')->willReturn([
			['id' => 't1', 'createdAt' => '2027-01-01T08:00:00Z', 'participantRefs' => ['staff-leerkracht-5a', 'ouder-1'], 'recordLabel' => 'Groep 5a'],
			['id' => 't2', 'createdAt' => '2027-01-02T08:00:00Z', 'participantRefs' => ['staff-leerkracht-5a']],
		]);
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('findBySubjectRef')->willReturn(['displayName' => 'Fatima El-Amrani']);

		$response = $this->controller($messaging, accounts: $accounts)->chatThreads();

		$this->assertSame(
			[['id' => 't2', 'title' => 't2', 'unread' => 0], ['id' => 't1', 'title' => 'Fatima El-Amrani - Groep 5a', 'unread' => 0]],
			$response->getData()
		);
	}//end testChatThreadsListsIdAndATitleWithTheResidentAndTheRecord()

	/**
	 * Three threads: t1 has one unread resident message (waiting), t2 has a read
	 * resident message followed by the staff member's reply, t3 has a read resident
	 * message (waiting, nothing unread).
	 */
	private function threeThreadMessaging(): GuardianMessagingLeafInterface {
		$staff = 'staff-leerkracht-5a';
		$resident = static fn (string $at, array $readBy): array => ['senderRef' => 'ouder-1', 'sentAt' => $at, 'readBy' => $readBy];
		$threads = [
			't1' => [$resident('2027-01-01T09:00:00Z', [])],
			't2' => [$resident('2027-01-01T09:00:00Z', [$staff]), ['senderRef' => $staff, 'sentAt' => '2027-01-01T10:00:00Z', 'readBy' => []]],
			't3' => [$resident('2027-01-01T07:00:00Z', [$staff])],
		];

		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('listThreads')->willReturn(array_map(static fn (string $id): array => ['id' => $id, 'createdAt' => '2027-01-01T08:00:00Z'], array_keys($threads)));
		$messaging->method('listMessages')->willReturnCallback(static fn (string $id): array => $threads[$id]);

		return $messaging;
	}//end threeThreadMessaging()

	public function testChatThreadsCarryTheUnreadCountOfEachThread(): void {
		$rows = $this->controller($this->threeThreadMessaging())->chatThreads()->getData();

		$counts = array_column($rows, 'unread', 'id');
		ksort($counts);

		$this->assertSame(['t1' => 1, 't2' => 0, 't3' => 0], $counts);
	}//end testChatThreadsCarryTheUnreadCountOfEachThread()

	public function testChatThreadsUnreadFilterKeepsOnlyThreadsWithUnreadMessages(): void {
		$rows = $this->controller($this->threeThreadMessaging())->chatThreads('unread')->getData();

		$this->assertSame(['t1'], array_column($rows, 'id'));
	}//end testChatThreadsUnreadFilterKeepsOnlyThreadsWithUnreadMessages()

	public function testChatThreadsWaitingFilterKeepsThreadsWhoseNewestMessageIsNotTheStaffMembers(): void {
		$rows = $this->controller($this->threeThreadMessaging())->chatThreads('waiting')->getData();

		$this->assertEqualsCanonicalizing(['t1', 't3'], array_column($rows, 'id'));
	}//end testChatThreadsWaitingFilterKeepsThreadsWhoseNewestMessageIsNotTheStaffMembers()

	public function testChatMarkAllReadMarksOnlyThreadsWithUnreadMessages(): void {
		$messaging = $this->threeThreadMessaging();
		$messaging->expects($this->once())->method('markThreadRead')->with('t1', 'staff-leerkracht-5a', true)->willReturn(true);

		$this->assertSame(Http::STATUS_NO_CONTENT, $this->controller($messaging)->chatMarkAllRead()->getStatus());
	}//end testChatMarkAllReadMarksOnlyThreadsWithUnreadMessages()

	public function testChatMessagesMarkOwnMessagesAsUsAndReshapeTheRest(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->expects($this->once())->method('listMessages')->with('t1', 'staff-leerkracht-5a', true)->willReturn([
			['id' => 'm1', 'senderRef' => 'ouder-1', 'body' => 'Hallo', 'sentAt' => '2027-01-01T08:00:00Z'],
			['senderRef' => 'staff-leerkracht-5a', 'body' => 'Dag', 'sentAt' => '2027-01-01T09:00:00Z'],
		]);

		$messaging->expects($this->once())->method('markThreadRead')->with('t1', 'staff-leerkracht-5a', true)->willReturn(true);

		$response = $this->controller($messaging)->chatMessages('t1');

		$this->assertSame(
			[
				['id' => 'm1', 'side' => 'them', 'author' => '', 'text' => 'Hallo', 'time' => '2027-01-01T08:00:00Z'],
				['id' => '1', 'side' => 'us', 'author' => '', 'text' => 'Dag', 'time' => '2027-01-01T09:00:00Z'],
			],
			$response->getData()
		);
	}//end testChatMessagesMarkOwnMessagesAsUsAndReshapeTheRest()

	public function testChatMessagesAnswers404ForAThreadOfSomeoneElse(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('listMessages')->willReturn(null);
		$messaging->expects($this->never())->method('markThreadRead');

		$response = $this->controller($messaging)->chatMessages('foreign');

		$this->assertSame([Http::STATUS_NOT_FOUND, ['error' => 'not_found']], [$response->getStatus(), $response->getData()]);
	}//end testChatMessagesAnswers404ForAThreadOfSomeoneElse()

	public function testChatPostStoresTheMessageAsTheStaffMembersOwnReply(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->expects($this->once())->method('postMessage')
			->with('t1', 'staff-leerkracht-5a', true, 'Tot morgen')
			->willReturn(true);

		$this->assertSame(Http::STATUS_NO_CONTENT, $this->controller($messaging)->chatPost('t1', 'Tot morgen')->getStatus());
	}//end testChatPostStoresTheMessageAsTheStaffMembersOwnReply()

	public function testChatPostAnswers404ForAThreadOfSomeoneElse(): void {
		$messaging = $this->createMock(GuardianMessagingLeafInterface::class);
		$messaging->method('postMessage')->willReturn(false);

		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller($messaging)->chatPost('foreign', 'hi')->getStatus());
	}//end testChatPostAnswers404ForAThreadOfSomeoneElse()
}//end class
