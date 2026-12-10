# Tasks: inbox-split-record-filters

- [x] **T1**: Register and shell: `inboxSplit` layout keys (register 0.206.0, portal 0.92.0), projected by `PortalInboxSplitLayout` through PortalShell — PHPUnit `PortalInboxSplitLayoutTest`, `PortaliqRegisterConfigTest`
- [x] **T2**: InboxPage: list head, chosen fixed tabs with names, record filters, pills, sender in the row line, the open message's from line with the linked record, bubble, no end buttons; `splitTabs(messages, config)`, `aboutOf`, `unreadRecords`, `about:` tabs — node `tests/site-inbox-split.spec.mjs`
- [x] **T3**: InboxReply `compact` inside the open message (Uw antwoord, Document toevoegen, Verstuur antwoord) — node `tests/site-inbox-split.spec.mjs`
- [x] **T4**: Styles under `.pq-inbox-split__list-head`, `--pills`, `__from-line`, `__body--bubble`, tokens only
- [x] **T5**: mijn-lindenmark sets the board's layout (nl, en, fr, de)
- [x] **T6**: A message the split inbox reads by itself (`readOnOpen`) stays open: the watcher pins it before marking it read, so the next unread one is no longer opened and read in turn — node `tests/site-inbox-split.spec.mjs`
- [x] **T7**: Checked live
  - Measured 10 Dec 2026 (NC 34 + PG 16, OpenRegister main, dossiq/buildiq/thematiq development, frankendesk set, Chromium 1440 as Noor Lindqvist): nl Postvak (5) / 2 ongelezen, Alles · Ongelezen · LM-2026-00871 · LM-2026-00794, rows Team · case · moment, open message 'Van Team Bevolkingsregister · vandaag 09.12 uur · hoort bij LM-2026-00871' (linked), text in the bubble, Uw antwoord / Document toevoegen / Verstuur antwoord; filter LM-2026-00794 lists its two messages; en Inbox (5) / 2 unread / All · Unread / From … · belongs to …; an answer sent from the open message is stored citizen_to_handler with the case and 'Re: <subject>'; 0 page errors. Not built: the case title after the number (dossiq's inbox rows carry no `aboutTitle` yet).
