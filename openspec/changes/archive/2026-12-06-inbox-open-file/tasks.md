# Tasks
- [x] T01 InboxPage: Openen beside Downloaden when `inboxSplit.openFiles`; tab opened on the click
- [x] T02 portalApi.openFile through the scoped download
- [x] T03 PortalShell boolean; portal schema 0.79.0, register 0.188.0; mijn-kvk on
- [x] T04 tests: shell, register config, node template check
- [x] T05 measure kvk-PtMessages on a runner
  - Measured 6 Dec 2026 (helper portaliq-2): NC 34.0.6 + PostgreSQL 16 (php -S), OpenRegister main 920c0ab4, portaliq development 290d488, dossiq 578a1814, thematiq ab9c12a (kvk set), buildiq fa9e287, files_antivirus 6.5.1 (clamscan); Handelsregister packages, `portaliq:example-site:install mijn-kvk`, `openregister:example-set:install kvk --daily`, then workspace-demo 02085b1 demos/kvk/snapshot/seed.sh (Fenna's business account, overview case, six messages, three letter PDFs). compdiff on design-system efa639b with the workspace-demo kvk.tsv row (`--ds kvk --chrome --login business`): kvk-PtMessages 11/11 paired, 0 flagged. Openen sits beside Downloaden on the letter as the board draws it; the click opens the tab first and the scoped download answers 200 application/pdf into it (checked with Playwright as Fenna).
