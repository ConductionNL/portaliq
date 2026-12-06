# Proposal: inbox-split

## Why

Board kvk/PtMessages draws the inbox as a list in a 420px column (tabs Alle, Nieuw and Met bijlage,
each with a count; one compact row per message with an unread mark, the record and the moment) and
the chosen message open beside it as a card (sender with a mark, title, when it came in, the
download and case buttons, what it is about, the text in paragraphs, its attachment, a note, and
mark as read). The live inbox draws a stack of cards with checkboxes and a delete per card, so
compdiff flags the page as 11 high / 5 medium.

## What changes

- A portal key `inboxSplit` (object; register 0.183.0, portal 0.75.0): when set, the inbox is the
  list beside the open message. Its texts: `intro` (the line under the heading, with `{count}` and
  `{unread}`), `listNote` (under the list), `detailNote` (in the open message), `senderMark` (a
  short mark before the sender), each text with a per-language map (`intros`, `listNotes`,
  `detailNotes`). PortalShell projects it (trimmed, capped).
- The tabs are all, new (unread) and with attachment (`_files`), each with its count.
- The message open beside the list is the one the resident chose while it is on the tab, else the
  newest unread, else the newest. Choosing an unread message marks it read, as opening it does.
- Without `inboxSplit` nothing changes: the cards, the bulk delete and the tabs stay as they are.

## Impact

portaliq only (InboxPage, inbox.js, strings, site-theme.css under `.pq-inbox-page--split`,
PortalShell, the register). The kvk example site sets `inboxSplit` in a follow-up commit of this
change.
