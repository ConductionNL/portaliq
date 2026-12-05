# Tasks: an-inbox-shows-a-conversation-once

- [x] 1. `InboxMessageFields`: `threadField` on an inbox collection, served on the row as `thread`
  - PHPUnit `InboxMessageFieldsTest`
- [x] 2. `inbox.js`: `conversationKeyOf`, `conversationsOf` (newest message per conversation) and `earlierInConversation`; `InboxPage.vue` lists and tabs conversations
  - `node --test tests/inbox-conversations.spec.mjs`
- [x] 3. `MessagePage.vue`: "Earlier in this conversation" under the opened message
  - `node --test tests/inbox-conversations.spec.mjs`
- [x] 4. i18n en and nl
- [x] 5. Every tab names how many conversations it holds, as the unread one does (board zuidwaard/PtMessages: Alle 6, Nieuw 2, Over mijn project 4, Facturen 1)
  - `node --test tests/inbox-conversations.spec.mjs`
