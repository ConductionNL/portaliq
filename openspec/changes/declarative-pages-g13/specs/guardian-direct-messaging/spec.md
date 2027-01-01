## MODIFIED Requirements

### Requirement: The staff conversations page shows the staff member's record threads and lets them reply
The page is a manifest `chat` page over the staff messaging endpoints. It lists the staff member's threads newest first with a search and the filters "Unread" and "Waiting for your reply" (threads whose newest message is not the staff member's), shows an unread count on each row, and opens a thread with a reply box. Opening a thread marks it read, and "Mark all as read" in the page header marks every thread with unread messages read. The menu entry "Conversations" keeps the count of threads with unread messages. Residents start threads and staff only reply.

**Dropped from the hand-written page, by decision:** the record choice ("Filtering on one pupil"), the "All" filter and its counts, the row's record line and newest-message preview, the "New since your last visit" separator and the "Read by" line. They have no equivalent on the chat page; a record filter is a library story if the schools ask for it.

#### Scenario: The page is manifest config
- **GIVEN** the page `RecordConversations` on `/conversations`
- **WHEN** it loads
- **THEN** the manifest declares it as `type: "chat"` and `RecordConversationsView` is no longer a routed `type: "custom"` page
- @e2e exclude: a manifest declaration, checked by tests/record-conversations-page.spec.mjs

#### Scenario: A teacher sees his threads with their unread counts
- **GIVEN** Meester Daan has threads, two of them with unread messages
- **WHEN** he opens the page
- **THEN** every thread is listed and each unread thread shows its count
- @e2e tests/e2e/record-conversations.spec.ts ("A teacher sees his threads with their unread counts")

#### Scenario: Opening a thread marks it read
- **GIVEN** a thread with unread messages the staff member takes part in
- **WHEN** they open it
- **THEN** its messages are listed oldest first and the thread is marked read for them
- @e2e exclude: the chat page's thread view needs a running stack to drive; covered by tests/Unit/Controller/MessageStaffControllerTest.php (testChatMessagesMarkOwnMessagesAsUsAndReshapeTheRest)

#### Scenario: A staff member replies in a thread
- **GIVEN** a thread the staff member takes part in
- **WHEN** they send a message from the chat page
- **THEN** the reply is stored through the staff post route after the participation check
- @e2e exclude: covered by tests/Unit/Controller/MessageStaffControllerTest.php (testChatPostStoresTheMessageAsTheStaffMembersOwnReply); a Playwright test follows once a stack is available

#### Scenario: A thread of someone else
- **GIVEN** a thread id the staff member does not take part in
- **WHEN** the chat page asks for its messages
- **THEN** the answer is 404 and nothing is marked read
- @e2e exclude: the 404 is covered by tests/Unit/Controller/MessageStaffControllerTest.php (testChatMessagesAnswers404ForAThreadOfSomeoneElse)

#### Scenario: Filtering to the unread and waiting threads
- **GIVEN** the chat page declares `threadFilters` "Unread" and "Waiting for your reply"
- **WHEN** the staff member chooses one
- **THEN** the list is read again from `GET /api/staff/messages/chat/threads?filter=unread` (or `waiting`), which keeps the threads with unread messages, or those whose newest message is not the staff member's
- **AND** each row shows its unread count
- @e2e tests/e2e/record-conversations.spec.ts ("Filtering to the unread and waiting threads")

#### Scenario: Mark all as read
- **GIVEN** the chat page declares a `markAllReadEndpoint`
- **WHEN** the staff member chooses "Mark all as read"
- **THEN** `POST /api/staff/messages/chat/threads/read` marks every thread with unread messages read for them and the list reloads without unread counts
- @e2e tests/e2e/record-conversations.spec.ts ("Mark all as read clears every unread count")

#### Scenario: Nothing yet
- **GIVEN** the staff thread list is empty
- **WHEN** the page loads
- **THEN** it lists no thread and offers no reply box
- @e2e tests/e2e/record-conversations.spec.ts ("Nothing yet")
