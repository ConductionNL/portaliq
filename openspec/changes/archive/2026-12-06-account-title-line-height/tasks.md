# Tasks
- [x] token on the own-area title rule, page title line as fallback
- [x] node test tests/site-look/resident-controls.spec.mjs updated
- [x] kvk set value 43.2px (thematiq)
- [x] compdiff kvk-PtMessages / kvk-PtCompany: pageHeader lineHeight 43.2, PtMessages titleY 216
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development (+ #3836, #3837), dossiq, pipelinq, buildiq development, thematiq development a9b9874 with the kvk set applied, dossiq's four Handelsregister packages, `openregister:example-set:install kvk`, `portaliq:example-site:install mijn-kvk`, Fenna's account, tasks, branch case and messages as workspace-demo demos/kvk/snapshot/seed.sh makes them, compdiff (design-system bbb00bc) with the kvk.tsv rows (--ds kvk --chrome). kvk-PtMessages: pageHeader 36px on the 43.2 line (board 43.2), titleY 215 / 216, title x 138 / 138, 0 flags; kvk-PtCompany: pageHeader 43.2 / 43.2 (its titleY 215 against 242 follows from the date line the board draws above the company name, not the line box).
