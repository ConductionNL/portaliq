# Tasks: a-portal-lays-out-contributed-blocks

- [x] 1. Register 0.154.0 / portal 0.50.0: `blockLayout`; `blockNotes` items carry `type` and `place`. `PortalBlockLayout` projects the layout into the site shell; `PortalBlockNotes` keeps `type` and `place`.
  - Files: lib/Settings/portaliq_register.json, lib/Service/Cms/PortalBlockLayout.php, lib/Service/Cms/PortalBlockNotes.php, lib/Service/Cms/PortalShell.php
  - Test: tests/Unit/Service/Cms/PortalBlockLayoutTest.php, tests/Unit/Settings/PortaliqRegisterConfigTest.php
- [x] 2. The site applies the layout (`withBlockLayout`), draws the page in parts (`pageParts`) with a side column, and the notes placed aside (`asideNotesFor`, `BlockNote` aside).
  - Files: src/site/lib/blockLayout.js, src/site/components/mijn/blockNotes.js, src/site/components/mijn/BlockNote.vue, src/site/pages/collections/ContributionPage.vue
  - Test: tests/block-layout.spec.mjs, tests/block-notes.spec.mjs
- [x] 3. Step bars read the step-bar tokens; site `mijnoverheid-voorbeeld` sets them, its `blockLayout` and the "Uw rechten" note.
  - Files: src/site/components/mijn/ProcessSteps.vue, lib/Settings/sites/mijnoverheid-voorbeeld.json
  - Test: tests/block-layout.spec.mjs ("the ministry portal lays out its case page as board PtCase")
- [x] 4. Live on Nextcloud 34 with PostgreSQL 16, OpenRegister main, dossiq development, seed `portaliq:example-site:install mijnoverheid-voorbeeld`, `dossiq:package:install subsidie kamervragen beleidsnota`, `openregister:example-set:install voorbeeldzaken`: Esther van Dam's MVZ-2026-1187 draws Stappen as bars (done rgb(57,135,12), current rgb(21,66,115), to do rgb(203,213,225)), Uw verzoek / Documenten / Verloop in the main column, Uw taken bij deze zaak and Uw rechten (list) aside; in English Steps / Your request / Documents / History / Your rights; the overview keeps one column without Uw rechten.
