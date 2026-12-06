# Tasks
- [x] T01 InboxPage: draw `inboxSplit.detailNoteIconPath` before the detail note; site-theme.css: 20 px mark, 12 px gap
- [x] T02 PortalShell: pass `detailNoteIconPath` through when it is an SVG path, else ''
- [x] T03 portal schema: `inboxSplit.detailNoteIconPath` (register 0.185.0, portal 0.77.0)
- [x] T04 mijn-kvk.json: the shield-check path
- [x] T05 measure kvk-PtMessages on a runner
  - Measured 6 Dec 2026 (dossiq-5): NC 34.0.6 + PostgreSQL 16.15 (php -S), OpenRegister main bd5fef94, portaliq development de73ef2, dossiq 312c77c7, thematiq fe1c0e6 (kvk set), buildiq 33d3951; Handelsregister packages, `portaliq:example-site:install mijn-kvk`, `openregister:example-set:install kvk --daily`, then workspace-demo demos/kvk/snapshot/seed.sh's Fenna blocks (business account, overview case and requests, six messages). compdiff on design-system main with the kvk.tsv rows (`--ds kvk --chrome`). kvk-PtMessages: the open message's note carries the 20 px shield-check mark before its text, as the board. 10 of 12 paired, 1 flagged; the two missing (the attachment card and the second unread row's place) and the flag (the note card paired against the board's attachment card) are seed data: the seed's messages carry no PDF attachment.
