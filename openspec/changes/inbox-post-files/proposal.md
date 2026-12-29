# An earlier post in the open thread shows its files

## Why

Board conduction/PtMessages shows a post's attachment inside that post's
bubble. With the whole thread in the open conversation (`inbox-thread-posts`),
only the opened message's files were shown, in the block under the thread, so
a file sent with an earlier message could not be reached from the thread.

## What changes

- In the open thread, every earlier post that carries files shows one button
  per file, with the file's name, inside its bubble; the button downloads it.
- The opened message keeps its files block under the thread, unchanged.
- A failed download says so under that post.

## Impact

- `src/site/pages/inbox/InboxPage.vue`, `css/site-theme.css`.
- Builds on `inbox-own-posts` (PR #5438). No register change.

Story: ConductionNL/portaliq#5225 (point 5 of the PtMessages comparison, third part).
