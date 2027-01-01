# guardian-direct-messaging Specification

## Purpose
A guardian-reachable, two-way messaging channel — teacher-to-parent (direct
threads) and teacher-to-group (group threads any in-audience guardian may
reply to) — closing finding 9.3. Designed against a
`GuardianMessagingLeafInterface` naming the shape OpenRegister's planned
`guardian-participant-messaging-leaf` would implement; `InAppMessagingLeaf`
is the first, self-contained implementation, so this app is not blocked on
that platform primitive shipping.

## Requirements

### Requirement: A guardian may start a direct thread with a teacher who teaches their child's group

A guardian MUST be able to create a `direct` `messageThread` with a staff
member, ONLY when that staff member actually teaches a group in the
guardian's own resolved audience (server-verified via
`GroupStaffFixtureReader` cross-checked against
`GuardianAudienceFixtureReader` — never a client-trusted participant list).
An attempt naming a staff member outside that reach MUST be refused before
any thread is created.

#### Scenario: A guardian starts a thread with their child's own teacher

- GIVEN a guardian whose audience includes `groep-5a`, taught by
  `staff-leerkracht-5a`
- WHEN the guardian creates a direct thread with `staff-leerkracht-5a`
- THEN the thread is created with both as participants
- @e2e exclude backend authorization contract — covered by PHPUnit; no
  distinct portaliq UI ships a teacher picker in this change

#### Scenario: A thread request naming an unreachable teacher is refused

- GIVEN a guardian whose audience does not include any group
  `staff-leerkracht-4c` teaches
- WHEN the guardian attempts to create a direct thread with
  `staff-leerkracht-4c`
- THEN the request is refused and no thread is created
- @e2e exclude fail-closed authorization invariant — pinned by
  `InAppMessagingLeafTest::testCreateThreadRefusesAStaffMemberOutsideTheGuardiansReach`;
  no UI surface

### Requirement: A group thread reaches every in-audience guardian, replies are two-way

A staff member MUST be able to create a `group` `messageThread` scoped to a
group they teach (verified via `GroupStaffFixtureReader`). Any guardian
whose own audience includes that group MUST be able to read and reply to
it; a guardian outside that group MUST NOT be able to read or post into it.

#### Scenario: A guardian in the group can read and reply

- GIVEN a group thread scoped to `groep-5a`
- WHEN a guardian whose audience includes `groep-5a` reads it
- THEN the thread's messages are visible, and posting a reply succeeds
- @e2e exclude backend participation contract — covered by PHPUnit; no
  distinct UI

#### Scenario: A guardian outside the group cannot read or post

- GIVEN the same group thread scoped to `groep-5a`
- WHEN a guardian whose audience does not include `groep-5a` attempts to
  read or post
- THEN both attempts are refused, identically to a non-existent thread (no
  existence oracle)
- @e2e exclude fail-closed participation invariant — pinned by
  `InAppMessagingLeafTest::testOutOfGroupGuardianCannotReadOrPost`; no UI

### Requirement: Every read/post/mark-read re-verifies participation server-side

`InAppMessagingLeaf::listMessages()`, `postMessage()`, and
`markThreadRead()` MUST re-verify, on EVERY call, that the calling subject
is a participant of the named thread (direct: in `participantRefs`; group:
their own group/staff-group audience includes the thread's `groupRef`) —
the SAME check `createThread()` uses, never a second implementation of it.
A non-participant's call MUST be refused identically whether the thread
exists or not (no existence oracle).

#### Scenario: A non-participant cannot post into a direct thread

- GIVEN a direct thread between guardian A and staff member S
- WHEN guardian B (not a participant) attempts to post into it
- THEN the post is refused and nothing is written
- @e2e exclude write-authorization invariant — pinned by
  `InAppMessagingLeafTest::testNonParticipantCannotPostIntoADirectThread`,
  asserting the write is never attempted; no UI surface

### Requirement: A message tracks who has read it

A `message` object MUST carry a `readBy[]` (subjectRefs). Marking a thread
read MUST record the calling subject exactly once per message, however many
times they read it (idempotent, mirroring the sibling
`news-and-newsletter-authoring` change's read-receipt discipline).

#### Scenario: Marking a thread read twice does not duplicate

- GIVEN a guardian who has already marked a thread's messages read
- WHEN they mark it read again
- THEN each message's `readBy` still contains exactly one entry for that
  guardian
- @e2e exclude idempotency invariant — pinned by PHPUnit; no UI surface

### Requirement: A staff member's inbox is bucketed by group with an unread count

`GET /api/staff/messages/inbox` MUST return every thread the calling staff
member participates in (the SAME set `listThreads()` already returns —
introducing no new authorization surface), bucketed by the thread's
`groupRef` for group threads, or under a `direct` bucket for direct threads.
Each thread entry MUST carry an unread count: the number of that thread's
messages whose `readBy` does not include the calling staff member's own
subjectRef, computed fresh on every request from the same `message.readBy`
data `markThreadRead()` writes — never a cached counter.

#### Scenario: Threads are bucketed correctly

- GIVEN a staff member participating in two group threads (`groep-5a`,
  `groep-3b`) and one direct thread
- WHEN they request their inbox
- THEN the response has a `groep-5a` bucket with one thread, a `groep-3b`
  bucket with one thread, and a `direct` bucket with one thread
- @e2e exclude backend aggregation contract — covered by PHPUnit; no
  distinct portaliq UI ships an inbox view in this change

#### Scenario: An unread count reflects the current read state exactly

- GIVEN a thread with three messages, two of which the staff member has not
  yet marked read
- WHEN they request their inbox before and after calling `markRead`
- THEN the unread count is 2 before and 0 after, with no intermediate
  cached value
- @e2e exclude backend read-state contract — pinned by
  `TeacherInboxServiceTest::testUnreadCountReflectsReadByExactly`; no UI
  surface

#### Scenario: The inbox never exposes a thread the staff member does not participate in

- GIVEN a group thread for `groep-4c`, which the calling staff member does
  not teach
- WHEN they request their inbox
- THEN that thread does not appear — the inbox is exactly `listThreads()`'s
  own result, reshaped, never a broader query
- @e2e exclude no-new-authorization-surface invariant — pinned by
  `TeacherInboxServiceTest::testInboxNeverExceedsListThreadsOwnResult`; no
  UI surface

### Requirement: A message records when the other side first read it

When a participant other than a message's sender marks the thread read and the message has no `readAt`, the message MUST get `readAt`, the current moment, together with the reader in `readBy`. `readAt` MUST NOT change after that, and the sender's own read MUST NOT set it.

#### Scenario: The teacher opens the guardian's message
- GIVEN Fatima's message to juf Esra, read by Fatima only
- WHEN juf Esra opens the conversation
- THEN the message's `readBy` holds Fatima and juf Esra, and `readAt` is the moment she opened it
- AND a second teacher opening it later leaves `readAt` as it was
- @e2e exclude server write, covered by PHPUnit `InAppMessagingLeafTest::testTheFirstReadByTheOtherSideRecordsWhen`

### Requirement: The sender sees when her message was read

On the messages page, a message the resident sent MUST show "Gelezen door {name} op {date}, {time}" under it once it has `readAt`, with the name of the person she wrote to, and MUST show nothing while it has none.

#### Scenario: Read by juf Esra
- GIVEN Fatima's message to juf Esra with `readAt` 5 October 2026 10:12
- WHEN Fatima opens the conversation
- THEN her message reads "Gelezen door Juf Esra op 5 oktober 2026, 10:12" under it
- @e2e exclude covered by tests/site-messages-per-record.spec.mjs 'her own message says when the other side read it, and nothing while unread' (node)

### Requirement: The staff thread list names the resident, the record and what is unread

`GET /api/staff/messages/threads` MUST answer every thread the signed-in staff member is party to, newest message first, each with the thread's own fields and: `residentName` (the display name of the portal account of the resident participant, else an empty string), `recordUrl` (the thread's stored record link, else an empty string) and `summary: {unread, lastBody, lastSentAt, lastFromMe}` counted for the staff member (`unread` is the number of messages in the thread that the staff member has not read and did not send; `lastBody` and `lastSentAt` are the newest message as written; `lastFromMe` is whether the staff member sent it). A thread without a `recordRef` (a group thread) MUST still be listed with an empty `recordLabel`.

#### Scenario: A teacher's threads carry who wrote and what is new
- GIVEN Fatima started a thread about Vera's enrolment with Meester Daan and wrote twice after his reply
- WHEN Meester Daan calls `GET /api/staff/messages/threads`
- THEN the thread lists with `residentName` "Fatima El-Amrani", `recordLabel` "Vera, Groep 7", `summary.unread` 2, `summary.lastFromMe` false and `summary.lastBody` the start of her newest message
- @e2e exclude covered by MessageStaffControllerTest::testTheStaffThreadListNamesTheResidentTheRecordAndWhatIsUnread (phpunit)

#### Scenario: A thread of another teacher is not listed
- GIVEN Juf Esra is the only staff party to a thread about Sami
- WHEN Meester Daan calls `GET /api/staff/messages/threads`
- THEN that thread is not in the answer
- @e2e exclude covered by MessageStaffControllerTest::testAThreadOfAnotherTeacherIsNotListed (phpunit)

### Requirement: The staff conversations page shows the staff member's record threads and lets them reply

Portaliq's Nextcloud app MUST have a page `RecordConversations` (route `/conversations`, menu entry "Conversations" under the "My Zuiddrecht" caption, with the number of threads that have unread messages as its counter) drawn to the board `portaliq/PtRecordConversations`. The page MUST show a thread list with, per thread: the resident's name (else the record's words), when the newest message was sent, "about {recordLabel}", the subject (`title`, else the start of the first message), the start of the newest message (prefixed "You:" when the staff member sent it) and a badge with the unread count while `summary.unread` is above zero. The list MUST offer the filters "All", "Unread" and "Waiting for your reply" (threads whose newest message is not the staff member's), each with its count, a choice per record over the records of the listed threads, and a search over resident name, record and subject. Opening a thread MUST show its messages oldest first with day separators, the resident's messages on the left with the sender's name and time and the staff member's own on the right with "Read by {residentName} on {readAt}" when `readAt` is set, a "New since your last visit" separator before the first message the staff member has not read, a labelled reply box "Your reply to {residentName}" with a Send button, a "Mark as read" button, and a link to the record when `recordUrl` is set. Opening a thread MUST call `POST /api/staff/messages/threads/{id}/read` and clear its badge; a sent reply MUST call `POST /api/staff/messages/threads/{id}/messages` and appear in the thread with the box emptied; a refused reply MUST say so in words and keep the text. "Mark all as read" in the page header MUST mark every listed thread with unread messages read. With no threads the page MUST say in words that no resident has written yet; a thread the staff member is not party to MUST show "This conversation was not found" and no messages.

#### Scenario: A teacher opens a parent's thread and replies
- GIVEN Meester Daan's list shows Fatima's thread about Vera with 2 unread
- WHEN he opens it, writes "Dat is goed" and sends it
- THEN the thread was marked read, its badge is gone, the reply is posted to that thread, shows on the right and the reply box is empty
- @e2e tests/e2e/record-conversations.spec.ts ("A teacher opens a parent's thread and replies"); also tests/record-conversations.spec.mjs ("the staff door calls the staff endpoints with the request token and never throws")

#### Scenario: Filtering on one pupil
- GIVEN threads about Vera, Lotte and Sem
- WHEN Meester Daan chooses "Vera El-Amrani, Groep 7" in the record choice
- THEN only the threads with that `recordRef` are listed and the filter counts follow
- @e2e tests/e2e/record-conversations.spec.ts ("Filtering on one pupil"); also tests/record-conversations.spec.mjs ("choosing one record lists only its threads"; "the list is newest first and every filter counts within the record choice and the search")

#### Scenario: Nothing yet
- GIVEN `GET /api/staff/messages/threads` answers an empty list
- WHEN the page loads
- THEN it says in words that no resident has written yet and shows no thread or reply box
- @e2e tests/e2e/record-conversations.spec.ts ("Nothing yet"); also tests/record-conversations.spec.mjs ("the page and the list say how many in words, and the empty page says no resident has written yet")

#### Scenario: A thread the teacher is not party to
- GIVEN the page opens a thread id for which `GET /api/staff/messages/threads/{id}/messages` answers 404
- WHEN the thread view loads
- THEN it says "This conversation was not found" and shows no reply box
- @e2e tests/e2e/record-conversations.spec.ts ("A thread the teacher is not party to"); also tests/record-conversations.spec.mjs ("the page and the list say how many in words, and the empty page says no resident has written yet")
