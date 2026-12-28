# A split inbox may name a conversation after its opening message

## Why

Board conduction/PtMessages lists Noor's upgrade conversation as "Plan voor de
upgrade naar Nextcloud 32", with the start of Noor's opening message as its
preview, although the conversation also holds a reply from the client. The
split inbox lists each conversation by its newest message, so once
pipelinq#5721 links Fatima's reply into that thread the row read "Bericht:
draaiboek upgrade", the reply's subject.

## What changes

- A portal's `inboxSplit` may set `threadTitle: true`. A listed conversation
  then shows the subject and preview of the message that opened it: the loaded
  message of the same conversation that names no `thread`, else the earliest.
- Its sender, moment and unread state stay those of its newest message, so the
  list still says who spoke last and when.
- mijn-conduction sets it. Without it nothing changes.

## Impact

- `lib/Service/Cms/PortalInboxSplitLayout.php`, the register schema (versions
  bumped), `src/site/pages/inbox/inbox.js` (`openingOf()`),
  `src/site/pages/inbox/InboxPage.vue`, `lib/Settings/sites/mijn-conduction.json`.
- Builds on `inbox-split-item-preview` (PR #5411) for the preview line.

Story: ConductionNL/portaliq#5225 (bb-8's follow-up to point 4).
