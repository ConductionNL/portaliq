# The open conversation names who takes part in it

## Why

Board conduction/PtMessages shows, under the open conversation's title, one
chip per person in the thread: Noor de Vries, Fatima el Idrissi, Bram Kok. The
client then sees at once who reads along. The split inbox showed only the
title.

## What changes

- A portal's `inboxSplit` may set `threadParticipants: true`. The open
  conversation then lists, under its title, one chip per person who wrote in
  its thread, each once, first writer first. A name is the post's head name
  (the sender before the first comma, else the source app's label).
- mijn-conduction sets it.
- Without the key nothing changes.

## Out of scope

- The board's last chip, the link to the environment the thread is about. The
  inbox rows carry no environment link yet.

## Impact

- `lib/Service/Cms/PortalInboxSplitLayout.php`, `lib/Settings/portaliq_register.json`
  (portal schema), `lib/Settings/sites/mijn-conduction.json`,
  `src/site/pages/inbox/inbox.js`, `InboxPage.vue`, `strings.js`, `css/site-theme.css`.
- Builds on `inbox-thread-posts` (PR #5436) and `inbox-own-posts` (PR #5438).

Story: ConductionNL/portaliq#5225 (point 5 of the PtMessages comparison, the participant chips).
