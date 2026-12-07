# Tasks
- [x] T01 portalMessage `waitsForYou` (schema 0.11.0, register 0.189.0)
- [x] T02 InboxPage split list: the badge; strings nl/en; CSS on the waiting-badge tokens
- [x] T03 tests: register config, node template check
- [x] T04 workspace-demo seed sets it on "We hebben nog een document nodig voor Marktplein 4"
  - workspace-demo#202 (b15a534): the seed sets `waitsForYou` on "We hebben nog een document nodig voor Marktplein 4".
- [x] T05 measure kvk-PtMessages on a runner
  - Measured 6 Dec 2026 (helper portaliq-2): NC 34.0.6 + PostgreSQL 16 (php -S), OpenRegister main 920c0ab4, portaliq development 290d488, dossiq 578a1814, thematiq ab9c12a (kvk set), buildiq fa9e287, files_antivirus 6.5.1 (clamscan); Handelsregister packages, `portaliq:example-site:install mijn-kvk`, `openregister:example-set:install kvk --daily`, then workspace-demo 02085b1 demos/kvk/snapshot/seed.sh (Fenna's business account, overview case, six messages, three letter PDFs). compdiff on design-system efa639b with the workspace-demo kvk.tsv row (`--ds kvk --chrome --login business`): kvk-PtMessages 11/11 paired, 0 flagged. The Wacht op jou chip sits on the Marktplein 4 row after the date, as the board.
