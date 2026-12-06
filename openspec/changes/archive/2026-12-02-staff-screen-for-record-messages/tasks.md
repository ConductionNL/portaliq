# Tasks: staff-screen-for-record-messages

The board is `portaliq/PtRecordConversations` (design-system #1324, 2 Dec 2026). It is the UI canon; the spec deltas in `specs/` follow it. Decided with the board: the screen lives in portaliq's own Nextcloud app (page `RecordConversations`, route `/conversations`, menu "Conversations" under the "My Zuiddrecht" caption), not as a learniq widget: the threads and the endpoints are portaliq's.

## 1. Board and spec

- [x] **T1**: the board `portaliq/PtRecordConversations` on identity.conduction.nl/screens, next to ParentMessages under "portaliq: ouders en school"; where it lives: portaliq's app
- [x] **T2**: the spec deltas from the board: `specs/guardian-direct-messaging/spec.md` (the staff thread list, the page with its states) and `specs/portal-contribution-contract/spec.md` (`contacts.recordLink`, `recordUrl` on the thread)

## 2. Backend

- [x] **T3**: `GET /api/staff/messages/threads` answers `residentName`, `recordUrl` and `summary` per thread, newest message first
  - Files: `lib/Controller/MessageStaffController.php` (`threads()`), the summary moved out of `MessageGuardianController::summaryOf` into one shared `lib/Service/Messaging/ThreadSummary.php` used by both controllers; the resident's display name through `PortalAccountServiceInterface` for the participant that is not the staff member
  - Spec ref: specs/guardian-direct-messaging, "The staff thread list names the resident, the record and what is unread"
  - Tests: PHPUnit `MessageStaffControllerTest` (unread counted for the staff member and not for their own messages, `lastFromMe`, `residentName` from the account, empty name when no account, a group thread still listed, another teacher's thread absent); `MessageGuardianControllerTest` stays green on the shared summary
  - Done 2 Dec 2026: `ThreadSummary::summaryOf()` is the one summary for both lists; the staff list sorts on the newest message, else the thread's start.
- [x] **T4**: `contacts.recordLink` on a collection and `recordUrl` on the thread
  - Files: `lib/Contribution/MessageContactsKeys.php` (keep `recordLink` only when it starts with `/apps/`, holds `{id}` once, at most 200 characters), `lib/Service/Messaging/MessageContactReader.php` (`contactFor` answers the declaring collection's `recordLink`), `lib/Service/Messaging/InAppMessagingLeaf.php` (`createContactThread` stores `recordUrl`), `lib/Settings/portaliq_register.json` (messageThread 0.3.0 with `recordUrl`, register version bumped)
  - Spec ref: specs/portal-contribution-contract, "A collection may name who a resident may write to about each row" (MODIFIED)
  - Tests: PHPUnit `MessageContactsKeysTest` (kept, dropped when outside `/apps/`, dropped without `{id}`), `InAppMessagingLeafTest` (the url stored), `MessageContactReaderTest` (the link answered)

## 3. The page

- [x] **T5**: the page `RecordConversations` in `src/manifest.json`: `type: custom`, `component: RecordConversationsView`, route `/conversations`, title "Conversations"; menu entry `ConversationsMenu` ("Conversations", icon `ForumOutline`, order 31, under `CapMijn`), counter = threads with unread messages
  - Files: `src/manifest.json`, `src/registry.js` (register the view), `src/views/conversations/RecordConversationsView.vue`
  - Test: `npm run check:manifest`; `tests/record-conversations-page.spec.mjs` asserts the page and the menu entry
  - Done 2 Dec 2026: the counter is `src/views/conversations/conversationsCounter.js`, a getter on the menu entry's `count` over a ref, set at the app's start from the staff thread list and by the page whenever a thread is read or answered. The board's school words ("ouders", "leerling", "Alle leerlingen") read as residents and records ("inwoners", "dossier", "Alle dossiers"), since the page serves every app that declares `contacts`.
- [x] **T6**: the thread list as drawn: resident name (else the record's words), when, "about {recordLabel}", subject (`title`, else the start of the first message), preview ("You:" when `lastFromMe`), unread badge; filters All, Unread, Waiting for your reply with counts; a choice per record; search over name, record and subject; "Mark all as read" in the header; the empty state in words
  - Files: `src/views/conversations/conversations.js` (pure logic: sorting newest first, the filters, the record choice, the search, the subject and preview words), `RecordConversationsView.vue`, `src/shared/portalApi.js` (a `staffMessaging()` door over `/api/staff/messages/*`, next to `messaging()`)
  - Spec ref: specs/guardian-direct-messaging, "The staff conversations page shows the staff member's record threads and lets them reply"
  - Tests: node `tests/record-conversations.spec.mjs` over `conversations.js` (sorting, each filter's count, the record choice, the search, "You:" prefix, the empty words), in `check:specs`
- [x] **T7**: the opened thread as drawn: messages oldest first with day separators, the resident's on the left with name and time, the staff member's on the right with "Read by {name} on {readAt}", the "New since your last visit" separator before the first unread message, the record link when `recordUrl` is set, the status chip "Waiting for your reply"; opening calls `read` and clears the badge; the reply box "Your reply to {residentName}" posts and empties, a refusal keeps the text and says so; "Mark as read"; the 404 state "This conversation was not found"
  - Files: `src/views/conversations/RecordConversationsView.vue`, `src/views/conversations/ConversationThread.vue`, `conversations.js` (the day separators and the new-marker position)
  - Tests: node `tests/record-conversations.spec.mjs` (separators, new-marker position, read line, 404 words); Playwright `tests/e2e/record-conversations.spec.ts` with the staff endpoints stubbed: open marks read, reply appears, refusal keeps the text
- [x] **T8**: `@spec` tags on every new method; `npm run lint`, `COMPOSER_PROCESS_TIMEOUT=0 composer check:strict` once before the PR

## 4. Live and closing

- [x] **T9**: live check next to the board, with learniq declaring `contacts` with a `recordLink` (learniq follow-up of `portal-message-contacts`): a parent writes about Vera on Wilgenboom, the teacher sees it under Conversations with the badge, opens it (badge gone), follows the record link into learniq, replies, and the parent sees the reply on the site
  - Done 2 Dec 2026 (cloud sandbox: Nextcloud 34, PostgreSQL 16, OpenRegister main, portaliq and learniq development with learniq#3059, thematiq, dossiq; learniq example set `po`): Fatima Hulstkamp (invited guardian, signed in at DigiD level through the callback's own account and session calls, since the sandbox has no DigiD broker) presses "Bericht aan Meester Daan" on Vera's page and sends "Vera komt dinsdag later"; Meester Daan sees the row under Conversations with the unread badge and the menu count, opens it (row badge gone, menu count one lower), follows "Record of Vera" to `/apps/learniq/learner-profiles/<Vera>` (learniq shows Vera Hulstkamp, Groep 7 · Meester Daan), replies; the reply box empties and Fatima reads the reply under Gesprekken on the site.
  - Found and fixed on the way: before her first message the button opened the overview, because the site switched the messages page on only for a resident who already had a thread. It is now also on when a collection declares `contacts` (`src/shared/portalNav.js` `shellSections`, scenario "Before the first message").
  - Deployment note: a teacher opens portaliq's app only as portaliq staff (`portaliq-medewerkers`, close-portaliq-register-to-staff); Meester Daan was added to that group for the check. Whether a contact an app names should reach Conversations without being portaliq staff is queued as a question.
- [x] **T10**: `openspec validate staff-screen-for-record-messages --strict`
