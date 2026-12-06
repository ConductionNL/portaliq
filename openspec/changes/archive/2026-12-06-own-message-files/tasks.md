# Tasks
- [x] T01 portalMessage `withFiles` (schema 0.10.0, register 0.186.0)
- [x] T02 PortalInboxReader: own messages with `withFiles` carry `_files`
- [x] T03 ContributionController::downloadFile: portaliq's own messages are a download source, ownership checked first
- [x] T04 unit tests (reader: listed only with the flag; controller: scoped read before the stream, foreign is 404)
- [x] T05 workspace-demo kvk seed: the letter PDF on "Bevestiging van je inschrijving", `withFiles: true`
  - workspace-demo#201 (6078e9d), extended by #204: the confirmation, the extract and the appointment carry a one-page letter PDF, `withFiles: true`.
- [x] T06 measure kvk-PtMessages on a runner
  - Measured 6 Dec 2026 (helper portaliq-2): NC 34.0.6 + PostgreSQL 16 (php -S), OpenRegister main 920c0ab4, portaliq development 290d488, dossiq 578a1814, thematiq ab9c12a (kvk set), buildiq fa9e287, files_antivirus 6.5.1 (clamscan); Handelsregister packages, `portaliq:example-site:install mijn-kvk`, `openregister:example-set:install kvk --daily`, then workspace-demo 02085b1 demos/kvk/snapshot/seed.sh (Fenna's business account, overview case, six messages, three letter PDFs). compdiff on design-system efa639b with the workspace-demo kvk.tsv row (`--ds kvk --chrome --login business`): kvk-PtMessages 11/11 paired, 0 flagged. The Bijlage card (file name, note, Openen, Downloaden) and the Met bijlage 3 count are drawn from the seeded letters; Brief downloaden (pdf) in the head and foot as the board.
