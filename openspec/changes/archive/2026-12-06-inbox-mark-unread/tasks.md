# Tasks
- [x] T01 ContributionController::markUnread + route (DELETE .../read); 409 for a collection with its own read date
- [x] T02 portalApi.markMessageUnread; inbox.js markedUnread
- [x] T03 InboxPage: `inboxSplit.readOnOpen` (watch the open id), `inboxSplit.markUnread` (the button)
- [x] T04 PortalShell passes both as booleans; portal schema 0.78.0, register 0.187.0
- [x] T05 mijn-kvk sets both
- [x] T06 tests: controller (write, 409, 404/403), shell, register config, node (markedUnread, template)
- [x] T07 measure kvk-PtMessages on a runner
  - Measured 6 Dec 2026 (helper portaliq-2): NC 34.0.6 + PostgreSQL 16 (php -S), OpenRegister main 920c0ab4, portaliq development 290d488, dossiq 578a1814, thematiq ab9c12a (kvk set), buildiq fa9e287, files_antivirus 6.5.1 (clamscan); Handelsregister packages, `portaliq:example-site:install mijn-kvk`, `openregister:example-set:install kvk --daily`, then workspace-demo 02085b1 demos/kvk/snapshot/seed.sh (Fenna's business account, overview case, six messages, three letter PDFs). compdiff on design-system efa639b with the workspace-demo kvk.tsv row (`--ds kvk --chrome --login business`): kvk-PtMessages 11/11 paired, 0 flagged. Live as Fenna (Playwright, writes allowed): the message the split inbox opens by itself is marked read and the button reads Markeer als ongelezen as the board; clicking it makes the message unread again (Markeren als gelezen). compdiff runs read-only, so its own capture keeps the opened message unread; that is the tool, not the page.
