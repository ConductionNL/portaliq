<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Messaging;

use OCA\Portaliq\Service\Messaging\InAppMessagingLeaf;
use OCA\Portaliq\Service\Messaging\MessageStore;
use OCA\Portaliq\Service\Messaging\MessageThreadAccessGuard;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-a-guardian-may-start-a-direct-thread-with-a-teacher-who-teaches-their-childs-group
 */
class InAppMessagingLeafTest extends TestCase {

	public function testCreateThreadRefusesAStaffMemberOutsideTheGuardiansReach(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('canCreateDirect')->willReturn(false);

		$store = $this->createMock(MessageStore::class);
		$store->expects($this->never())->method('save');

		$leaf = new InAppMessagingLeaf($store, $access);
		$id = $leaf->createThread('direct', ['guardian-1', 'staff-4c'], null, 'guardian-1');

		$this->assertNull($id);
	}//end testCreateThreadRefusesAStaffMemberOutsideTheGuardiansReach()

	public function testCreateDirectThreadSucceedsWhenAllowed(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('canCreateDirect')->willReturn(true);

		$store = $this->createMock(MessageStore::class);
		$store->expects($this->once())->method('save')->with('messageThread', $this->callback(fn (array $o): bool => $o['kind'] === 'direct'))->willReturn('thread-1');

		$leaf = new InAppMessagingLeaf($store, $access);
		$id = $leaf->createThread('direct', ['guardian-1', 'staff-5a'], null, 'guardian-1');

		$this->assertSame('thread-1', $id);
	}//end testCreateDirectThreadSucceedsWhenAllowed()

	public function testOutOfGroupGuardianCannotReadOrPost(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturn(false);

		$store = $this->createMock(MessageStore::class);
		$store->method('findAll')->willReturn([['id' => 'thread-1', 'kind' => 'group', 'groupRef' => 'groep-5a']]);
		$store->method('rowId')->willReturn('thread-1');
		$store->expects($this->never())->method('save');

		$leaf = new InAppMessagingLeaf($store, $access);

		$this->assertNull($leaf->listMessages('thread-1', 'guardian-outsider', false));
		$this->assertFalse($leaf->postMessage('thread-1', 'guardian-outsider', false, 'hi'));
	}//end testOutOfGroupGuardianCannotReadOrPost()

	public function testNonParticipantCannotPostIntoADirectThread(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturn(false);

		$store = $this->createMock(MessageStore::class);
		$store->method('findAll')->willReturn([['id' => 'thread-1', 'kind' => 'direct', 'participantRefs' => ['guardian-1', 'staff-1']]]);
		$store->method('rowId')->willReturn('thread-1');
		$store->expects($this->never())->method('save');

		$leaf = new InAppMessagingLeaf($store, $access);

		$this->assertFalse($leaf->postMessage('thread-1', 'guardian-2', false, 'hi'));
	}//end testNonParticipantCannotPostIntoADirectThread()

	public function testPostMessageSucceedsForAParticipant(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturn(true);

		$store = $this->createMock(MessageStore::class);
		$store->method('findAll')->willReturn([['id' => 'thread-1', 'kind' => 'direct', 'participantRefs' => ['guardian-1', 'staff-1']]]);
		$store->method('rowId')->willReturn('thread-1');
		$store->expects($this->once())->method('save')->with('guardianMessage', $this->anything())->willReturn('message-1');

		$leaf = new InAppMessagingLeaf($store, $access);

		$this->assertTrue($leaf->postMessage('thread-1', 'guardian-1', false, 'hi'));
	}//end testPostMessageSucceedsForAParticipant()

	/**
	 * A thread is asked for by id first; a store that does not narrow by id
	 * still finds it through the full read.
	 */
	public function testAThreadIsFoundByIdOrByTheFullRead(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturn(true);
		$thread = ['id' => 'thread-1', 'kind' => 'direct', 'participantRefs' => ['guardian-1', 'staff-1']];

		$byId = $this->createMock(MessageStore::class);
		$byId->method('rowId')->willReturnCallback(fn (array $row) => $row['id'] ?? null);
		$byId->expects($this->exactly(2))->method('findAll')->willReturnMap([
			['messageThread', [], ['thread-1'], [$thread]],
			['guardianMessage', ['threadRef' => 'thread-1'], null, [['id' => 'msg-1', 'threadRef' => 'thread-1']]],
		]);
		$this->assertCount(1, (new InAppMessagingLeaf($byId, $access))->listMessages('thread-1', 'guardian-1', false));

		$fullRead = $this->createMock(MessageStore::class);
		$fullRead->method('rowId')->willReturnCallback(fn (array $row) => $row['id'] ?? null);
		$fullRead->method('findAll')->willReturnMap([
			['messageThread', [], ['thread-1'], []],
			['messageThread', [], ['thread-9'], []],
			['messageThread', [], null, [['id' => 'thread-0'], $thread]],
			['guardianMessage', ['threadRef' => 'thread-1'], null, []],
		]);
		$this->assertSame([], (new InAppMessagingLeaf($fullRead, $access))->listMessages('thread-1', 'guardian-1', false));
		$this->assertNull((new InAppMessagingLeaf($fullRead, $access))->listMessages('thread-9', 'guardian-1', false));
	}//end testAThreadIsFoundByIdOrByTheFullRead()

	/**
	 * An empty thread id finds no thread and reads nothing.
	 */
	public function testAnEmptyThreadIdReadsNothing(): void {
		$store = $this->createMock(MessageStore::class);
		$store->expects($this->never())->method('findAll');

		$this->assertNull((new InAppMessagingLeaf($store, $this->createMock(MessageThreadAccessGuard::class)))->listMessages('', 'guardian-1', false));
	}//end testAnEmptyThreadIdReadsNothing()

	public function testMarkThreadReadIsIdempotent(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturn(true);

		$store = $this->createMock(MessageStore::class);
		$store->method('findAll')->willReturnMap([
			['messageThread', [], ['thread-1'], [['id' => 'thread-1', 'kind' => 'direct', 'participantRefs' => ['guardian-1', 'staff-1']]]],
			['guardianMessage', ['threadRef' => 'thread-1'], null, [['id' => 'msg-1', 'threadRef' => 'thread-1', 'readBy' => ['guardian-1']]]],
		]);
		$store->method('rowId')->willReturnCallback(fn (array $row) => $row['id'] ?? null);
		// Already read by guardian-1 — save must NEVER be called again.
		$store->expects($this->never())->method('save');

		$leaf = new InAppMessagingLeaf($store, $access);

		$this->assertTrue($leaf->markThreadRead('thread-1', 'guardian-1', false));
	}//end testMarkThreadReadIsIdempotent()

	public function testMarkThreadReadAppendsAFirstTimeReceipt(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturn(true);

		$store = $this->createMock(MessageStore::class);
		$store->method('findAll')->willReturnMap([
			['messageThread', [], ['thread-1'], [['id' => 'thread-1', 'kind' => 'direct', 'participantRefs' => ['guardian-1', 'staff-1']]]],
			['guardianMessage', ['threadRef' => 'thread-1'], null, [['id' => 'msg-1', 'threadRef' => 'thread-1', 'readBy' => []]]],
		]);
		$store->method('rowId')->willReturnCallback(fn (array $row) => $row['id'] ?? null);
		$store->expects($this->once())->method('save')->with('guardianMessage', $this->callback(fn (array $o): bool => $o['readBy'] === ['guardian-1']), 'msg-1');

		$leaf = new InAppMessagingLeaf($store, $access);

		$this->assertTrue($leaf->markThreadRead('thread-1', 'guardian-1', false));
	}//end testMarkThreadReadAppendsAFirstTimeReceipt()

	/**
	 * The first read by someone other than the sender stamps `readAt` once;
	 * the sender's own read and a second reader leave it as it is.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-a-message-records-when-the-other-side-first-read-it
	 */
	public function testTheFirstReadByTheOtherSideRecordsWhen(): void {
		$saved = $this->savedOnRead(message: ['senderRef' => 'guardian-1', 'readBy' => ['guardian-1']], readerRef: 'staff-1');
		$this->assertSame(['guardian-1', 'staff-1'], $saved['readBy']);
		$this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', $saved['readAt']);

		$own = $this->savedOnRead(message: ['senderRef' => 'guardian-1', 'readBy' => []], readerRef: 'guardian-1');
		$this->assertArrayNotHasKey('readAt', $own, 'the sender reading her own message is no receipt');

		$kept = $this->savedOnRead(message: ['senderRef' => 'guardian-1', 'readBy' => ['staff-1'], 'readAt' => '2026-10-05T10:12:00+00:00'], readerRef: 'staff-2');
		$this->assertSame('2026-10-05T10:12:00+00:00', $kept['readAt'], 'written once');
	}//end testTheFirstReadByTheOtherSideRecordsWhen()

	/**
	 * What markThreadRead saves for one message read by one reader.
	 *
	 * @param array<string, mixed> $message   The message, without its id and thread.
	 * @param string               $readerRef The reader.
	 *
	 * @return array<string, mixed>
	 */
	private function savedOnRead(array $message, string $readerRef): array {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturn(true);
		$store = $this->createMock(MessageStore::class);
		$store->method('findAll')->willReturnMap([
			['messageThread', [], ['thread-1'], [['id' => 'thread-1', 'kind' => 'direct', 'participantRefs' => ['guardian-1', 'staff-1']]]],
			['guardianMessage', ['threadRef' => 'thread-1'], null, [['id' => 'msg-1', 'threadRef' => 'thread-1'] + $message]],
		]);
		$store->method('rowId')->willReturnCallback(fn (array $row) => $row['id'] ?? null);
		$saved = [];
		$store->method('save')->willReturnCallback(function (string $schema, array $object) use (&$saved): string {
			$saved = $object;
			return 'msg-1';
		});
		(new InAppMessagingLeaf($store, $access))->markThreadRead('thread-1', $readerRef, false);
		return $saved;
	}//end savedOnRead()

	/**
	 * A thread with a proven contact carries the record, the subject line and
	 * the contact's name, and starts with the resident's message, already
	 * read by her (site-messages-per-record).
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-resident-may-start-a-conversation-only-with-a-contact-of-their-own-record
	 */
	public function testAContactThreadCarriesItsRecordAndFirstMessage(): void {
		$saved = [];
		$store = $this->createMock(MessageStore::class);
		$store->method('save')->willReturnCallback(
			static function (string $schema, array $object) use (&$saved): string {
				$saved[] = [$schema, $object];
				return $schema === 'messageThread' ? 'thread-7' : 'message-1';
			}
		);

		$leaf    = new InAppMessagingLeaf($store, $this->createMock(MessageThreadAccessGuard::class));
		$contact = ['staffRef' => 'po-leerkracht-09', 'name' => 'Meester Daan', 'role' => 'Leerkracht', 'recordRef' => 'enr-vera', 'recordLabel' => 'Vera, Groep 7'];

		$this->assertSame('thread-7', $leaf->createContactThread('fatima', $contact, 'Topografie', 'Moet Vera de kaart uit het hoofd kennen?'));
		$this->assertSame(['fatima', 'po-leerkracht-09'], $saved[0][1]['participantRefs']);
		$this->assertSame(['enr-vera', 'Vera, Groep 7', 'Topografie', 'Meester Daan'], [$saved[0][1]['recordRef'], $saved[0][1]['recordLabel'], $saved[0][1]['title'], $saved[0][1]['staffName']]);
		$this->assertSame(['guardianMessage', 'thread-7', 'fatima', ['fatima']], [$saved[1][0], $saved[1][1]['threadRef'], $saved[1][1]['senderRef'], $saved[1][1]['readBy']]);
	}//end testAContactThreadCarriesItsRecordAndFirstMessage()

	/**
	 * A contact with the collection's record link stores where a staff member
	 * opens the record, the id in place of `{id}`; without one it stores ''.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-name-who-a-resident-may-write-to-about-each-row
	 */
	public function testAContactThreadStoresTheRecordUrl(): void {
		$saved = [];
		$store = $this->createMock(MessageStore::class);
		$store->method('save')->willReturnCallback(
			static function (string $schema, array $object) use (&$saved): string {
				$saved[] = [$schema, $object];
				return $schema === 'messageThread' ? 'thread-7' : 'message-1';
			}
		);

		$leaf    = new InAppMessagingLeaf($store, $this->createMock(MessageThreadAccessGuard::class));
		$contact = ['staffRef' => 'po-leerkracht-09', 'name' => 'Meester Daan', 'recordRef' => 'e-412', 'recordLabel' => 'Vera, Groep 7'];
		$leaf->createContactThread('fatima', $contact + ['recordLink' => '/apps/learniq/#/enrolments/{id}'], 'Topografie', 'Hallo');
		$leaf->createContactThread('fatima', $contact, 'Topografie', 'Hallo');

		$this->assertSame('/apps/learniq/#/enrolments/e-412', $saved[0][1]['recordUrl']);
		$this->assertSame('', $saved[2][1]['recordUrl']);
	}//end testAContactThreadStoresTheRecordUrl()

	public function testAContactThreadWithoutAMessageOrWithHerselfIsNotStored(): void {
		$store = $this->createMock(MessageStore::class);
		$store->expects($this->never())->method('save');
		$leaf = new InAppMessagingLeaf($store, $this->createMock(MessageThreadAccessGuard::class));

		$this->assertNull($leaf->createContactThread('fatima', ['staffRef' => 'po-leerkracht-09'], 'x', '  '));
		$this->assertNull($leaf->createContactThread('fatima', ['staffRef' => 'fatima'], 'x', 'hallo'));
	}//end testAContactThreadWithoutAMessageOrWithHerselfIsNotStored()

	public function testCreateGroupThreadSucceedsWhenAllowed(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->expects($this->once())->method('canCreateGroup')->with('group-5a', 'staff-1')->willReturn(true);

		$store = $this->createMock(MessageStore::class);
		$store->expects($this->once())->method('save')->with(
			'messageThread',
			$this->callback(fn (array $o): bool => $o['kind'] === 'group' && $o['groupRef'] === 'group-5a' && $o['participantRefs'] === [] && $o['createdBy'] === 'staff-1')
		)->willReturn('thread-g');

		$this->assertSame('thread-g', (new InAppMessagingLeaf($store, $access))->createThread('group', [], 'group-5a', 'staff-1'));
	}//end testCreateGroupThreadSucceedsWhenAllowed()

	public function testAnUnknownKindOrARefusedGroupCreatesNothing(): void {
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('canCreateGroup')->willReturn(false);
		$access->method('canCreateDirect')->willReturn(true);
		$store = $this->createMock(MessageStore::class);
		$store->expects($this->never())->method('save');
		$leaf = new InAppMessagingLeaf($store, $access);

		$this->assertNull($leaf->createThread('group', [], 'group-5a', 'guardian-1'));
		$this->assertNull($leaf->createThread('broadcast', ['a', 'b'], null, 'a'));
	}//end testAnUnknownKindOrARefusedGroupCreatesNothing()

	public function testAContactThreadTheStoreRefusesHasNoFirstMessage(): void {
		$store = $this->createMock(MessageStore::class);
		$store->expects($this->once())->method('save')->willReturn(null);
		$leaf = new InAppMessagingLeaf($store, $this->createMock(MessageThreadAccessGuard::class));

		$this->assertNull($leaf->createContactThread('fatima', ['staffRef' => 'po-leerkracht-09'], 'Vraag', 'hallo'));
	}//end testAContactThreadTheStoreRefusesHasNoFirstMessage()

	public function testPostMessageRefusesAnEmptyPart(): void {
		$store = $this->createMock(MessageStore::class);
		$store->expects($this->never())->method('findAll');
		$store->expects($this->never())->method('save');
		$leaf = new InAppMessagingLeaf($store, $this->createMock(MessageThreadAccessGuard::class));

		$this->assertFalse($leaf->postMessage('', 'guardian-1', false, 'hoi'));
		$this->assertFalse($leaf->postMessage('thread-1', '', false, 'hoi'));
		$this->assertFalse($leaf->postMessage('thread-1', 'guardian-1', false, ''));
	}//end testPostMessageRefusesAnEmptyPart()

	public function testListThreadsKeepsOnlyThoseTheSubjectTakesPartIn(): void {
		$mine   = ['id' => 't1', 'participantRefs' => ['guardian-1', 'staff-1']];
		$theirs = ['id' => 't2', 'participantRefs' => ['guardian-2', 'staff-1']];
		$store  = $this->createMock(MessageStore::class);
		$store->method('findAll')->with('messageThread')->willReturn([$mine, $theirs]);
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturnCallback(static fn (array $thread, string $subjectRef, bool $isStaff): bool => in_array($subjectRef, $thread['participantRefs'], true));
		$leaf = new InAppMessagingLeaf($store, $access);

		$this->assertSame([$mine], $leaf->listThreads('guardian-1', false));
		$this->assertSame([], $leaf->listThreads('', false));
	}//end testListThreadsKeepsOnlyThoseTheSubjectTakesPartIn()

	/**
	 * A teacher who is no participant lists his staff threads without that thread, and one who is, with it.
	 *
	 * @spec openspec/specs/example-set-wilgenboom/spec.md#scenario-only-the-participants-read-it
	 *
	 * @return void
	 */
	public function testATeacherWhoIsNoParticipantDoesNotListTheThread(): void {
		$thread = ['id' => 't1', 'kind' => 'direct', 'recordRef' => 'po-leerling-147', 'participantRefs' => ['po-ouder-009', 'po-leerkracht-09']];
		$store  = $this->createMock(MessageStore::class);
		$store->method('findAll')->with('messageThread')->willReturn([$thread]);
		$access = $this->createMock(MessageThreadAccessGuard::class);
		$access->method('isParticipant')->willReturnCallback(
			static fn (array $thread, string $subjectRef, bool $isStaff): bool => $isStaff === true && in_array($subjectRef, $thread['participantRefs'], true)
		);
		$leaf = new InAppMessagingLeaf($store, $access);

		$this->assertSame([], $leaf->listThreads('po-leerkracht-03', true));
		$this->assertSame([$thread], $leaf->listThreads('po-leerkracht-09', true));
	}//end testATeacherWhoIsNoParticipantDoesNotListTheThread()

	public function testMarkThreadReadOfAThreadOutsideReachIsFalse(): void {
		$store = $this->createMock(MessageStore::class);
		$store->method('findAll')->willReturn([]);
		$store->expects($this->never())->method('save');
		$leaf = new InAppMessagingLeaf($store, $this->createMock(MessageThreadAccessGuard::class));

		$this->assertFalse($leaf->markThreadRead('thread-9', 'guardian-1', false));
	}//end testMarkThreadReadOfAThreadOutsideReachIsFalse()
}//end class
