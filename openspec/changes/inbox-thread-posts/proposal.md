# A split inbox may show the whole thread in the open conversation

## Why

Board conduction/PtMessages shows the open conversation as its whole thread:
Noor's opening message, Fatima's reply and Noor's answer, each post with a
hexagonal badge, the sender's name in bold, the role after it and the moment
on the right. The split inbox showed only the opened message in one bubble.

## What changes

- A portal's `inboxSplit` may set `threadPosts: true`. When the open
  conversation holds more than one loaded message, every message of it is
  shown, oldest first, one post each: the sender's badge (with `itemAvatar`),
  the name in bold and the role after it (pipelinq writes the sender as
  "Name, role"), the moment, and the text.
- A conversation of one message keeps the single bubble.
- mijn-conduction sets it. Without it nothing changes.

Not in this change, and still open on the story: participant chips in the
pane's head, a client's own posts drawn pale (the inbox rows carry no flag for
that yet), and the attachment per post.

## Impact

- `lib/Service/Cms/PortalInboxSplitLayout.php`, the register schema (versions
  bumped), `src/site/pages/inbox/inbox.js` (`threadPostsOf()`, `postHeadOf()`),
  `src/site/pages/inbox/InboxPage.vue`, `css/site-theme.css`,
  `lib/Settings/sites/mijn-conduction.json`.
- Builds on `inbox-thread-title` (PR #5435), which builds on PR #5411.

Story: ConductionNL/portaliq#5225 (point 5 of the PtMessages comparison, first part).
