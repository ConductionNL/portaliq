# Tasks: inbox-split-record-filters

- [x] **T1**: Register and shell: `inboxSplit` layout keys (register 0.206.0, portal 0.92.0), projected by `PortalInboxSplitLayout` through PortalShell — PHPUnit `PortalInboxSplitLayoutTest`, `PortaliqRegisterConfigTest`
- [x] **T2**: InboxPage: list head, chosen fixed tabs with names, record filters, pills, sender in the row line, the open message's from line with the linked record, bubble, no end buttons; `splitTabs(messages, config)`, `aboutOf`, `unreadRecords`, `about:` tabs — node `tests/site-inbox-split.spec.mjs`
- [x] **T3**: InboxReply `compact` inside the open message (Uw antwoord, Document toevoegen, Verstuur antwoord) — node `tests/site-inbox-split.spec.mjs`
- [x] **T4**: Styles under `.pq-inbox-split__list-head`, `--pills`, `__from-line`, `__body--bubble`, tokens only
- [x] **T5**: mijn-lindenmark sets the board's layout (nl, en, fr, de)
- [x] **T6**: Checked live on NC 34 + PG 16 as Noor (see the PR)
