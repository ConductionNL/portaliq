## MODIFIED Requirements

### Requirement: The staff conversations page shows the staff member's record threads and lets them reply
The page is a manifest `chat` page over the staff messaging endpoints.

#### Scenario: The page is manifest config
- **GIVEN** the page `RecordConversations` on `/conversations`
- **WHEN** it loads
- **THEN** the manifest declares it as `type: "chat"` and `RecordConversationsView` is no longer a routed `type: "custom"` page

#### Scenario: A staff member replies in a thread
- **GIVEN** a thread the staff member takes part in
- **WHEN** they send a message from the chat page
- **THEN** the reply is stored through the staff post route after the participation check

#### Scenario: A thread of someone else
- **GIVEN** a thread id the staff member does not take part in
- **WHEN** the chat page asks for its messages
- **THEN** the answer is 404 and the shared not-found state shows

#### Scenario: Filtering to the unread and waiting threads
- **GIVEN** the chat page declares `threadFilters` "Unread" and "Waiting for your reply"
- **WHEN** the staff member chooses one
- **THEN** the list is read again from `GET /api/staff/messages/chat/threads?filter=unread` (or `waiting`), which keeps the threads with unread messages, or those whose newest message is not the staff member's
- **AND** each row shows its unread count
- @e2e tests/e2e/record-conversations.spec.ts ("Filtering to the unread and waiting threads"); also tests/Unit/Controller/MessageStaffControllerTest.php

#### Scenario: Mark all as read
- **GIVEN** the chat page declares a `markAllReadEndpoint`
- **WHEN** the staff member chooses "Mark all as read"
- **THEN** `POST /api/staff/messages/chat/threads/read` marks every thread with unread messages read for them and the list reloads without unread counts
- @e2e tests/e2e/record-conversations.spec.ts ("Mark all as read clears every unread count"); also tests/Unit/Controller/MessageStaffControllerTest.php

