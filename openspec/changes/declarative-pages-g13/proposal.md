# Proposal: the staff conversations page is manifest config

## Why
`RecordConversations` (`/conversations`) is a 742-line hand-written view (`RecordConversationsView`) with its own header, filters and thread list. Every page of the fleet becomes manifest config over the shared widgets (decision of 29 Dec 2026). nextcloud-vue now ships `type: "chat"` with `threadsEndpoint`, `messagesEndpoint`, `threadSearch` and `recordsEndpoint` (ConductionNL/nextcloud-vue#3778, merged as ed1b2e7a).

## What changes
- `RecordConversations` becomes a `type: "chat"` page in `src/manifest.json`; the `type: "custom"` entry and `RecordConversationsView` go.
- The chat page reads `[{ id, title }]` threads, `[{ id, side, author, text, time }]` messages, and POSTs a new message as `{ message }`. The staff endpoints return portaliq's own shapes and take `body`, so a small adapter is added to `MessageStaffController` (chat threads, chat messages, chat post), each re-checking participation exactly as the existing routes do.
- The functions the old page offered stay reachable: the unread and waiting filters and "Mark all as read" are not in CnChatPage today. They need a library story (thread-list filters and a header action) before the old view can be deleted, so this change keeps `ConversationThread` and the counter until then.

## Out of scope
Changing who may read or post: participation is verified server side on every call, as before.
