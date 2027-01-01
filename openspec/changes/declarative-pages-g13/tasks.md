## Tasks
- [x] Bump `@conduction/nextcloud-vue` to a release that carries ConductionNL/nextcloud-vue#3825 (dev.62).
- [x] Adapter routes on `MessageStaffController` in the chat page's shapes, with unit tests (participation re-checked, 404 for a foreign thread).
- [x] `RecordConversations`: declare as `type: "chat"` with `threadsEndpoint`, `messagesEndpoint`, `threadSearch` (no `recordsEndpoint`: residents start threads, staff only reply).
- [ ] Library gap story: unread and waiting filters and a "Mark all as read" header action on the chat page.
- [ ] Delete `RecordConversationsView`, its CSS and specs once the gap story lands.
