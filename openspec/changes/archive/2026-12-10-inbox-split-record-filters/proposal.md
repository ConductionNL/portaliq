# Proposal: inbox-split-record-filters

## Why

Board frankendesk/PtMessages draws Mijn Lindenmark's Berichten as a list beside the open message,
like kvk/PtMessages, but laid out differently. The list has its own heading, "Postvak (14)", with "2
ongelezen" beside it. Round filters read Alles, Ongelezen and one per case with an unread message.
Each row's line starts with the sending team. The open message is headed by one line, "Van Team
Bevolkingsregister · vandaag 10:12 · hoort bij LM-2026-00871, Verhuizing doorgeven". Its text sits in
a tinted bubble, with the answer form under it: "Uw antwoord", "Verstuur antwoord", "Document
toevoegen". Mijn Lindenmark had no split inbox at all.

## What changes

- `inboxSplit` gains layout keys (register 0.206.0, portal 0.92.0), projected by the new
  `PortalInboxSplitLayout`: `listTitle(s)`, `listUnread(s)`, `tabs`, `tabNames`,
  `tabNamesByLanguage`, `recordTabs`, `tabCounts`, `tabStyle`, `itemSender`, `fromLine`,
  `bodyBubble`, `reply`, `endActions`.
- InboxPage draws them; `splitTabs` takes the portal's config, `messagesOnTab` knows `about:` keys.
- InboxReply gains `compact`: the answer text only, under the board's words.
- The mijn-lindenmark example site sets the board's layout in nl, en, fr and de.
- Fix: with `readOnOpen`, the split inbox opened the next unread message as soon as the first was
  read, and read that one too, until none was left unread. The message it opens by itself is now
  pinned before it is marked read.

## Impact

portaliq only. Without the new keys a split inbox (kvk) draws as before. The board's case title
after the number ("Verhuizing doorgeven") needs the message to carry it (`aboutTitle`); dossiq's
inbox does not name it yet, so the line shows the case number alone.
