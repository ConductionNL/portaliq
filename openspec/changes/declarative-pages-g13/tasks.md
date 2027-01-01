## Tasks
- [x] Bump `@conduction/nextcloud-vue` to a release that carries ConductionNL/nextcloud-vue#3825 (dev.62).
- [x] Adapter routes on `MessageStaffController` in the chat page's shapes, with unit tests (participation re-checked, 404 for a foreign thread).
- [x] `RecordConversations`: declare as `type: "chat"` with `threadsEndpoint`, `messagesEndpoint`, `threadSearch` (no `recordsEndpoint`: residents start threads, staff only reply).
- [x] Library gap story: unread and waiting filters and a "Mark all as read" header action on the chat page (nextcloud-vue#3934, dev.72).
- [x] Chat adapter: unread count per row, `?filter=unread|waiting`, and `POST /api/staff/messages/chat/threads/read`, with unit tests.
- [x] Delete `RecordConversationsView`, `ConversationThread`, their helpers and specs; keep the menu counter; rewrite the Playwright spec for the chat page (not run: no stack in this run).
