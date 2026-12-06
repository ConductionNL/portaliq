# Tasks
- [x] PortalOverviewAside keeps `icon`; PHPUnit PortalOverviewAsideTest
- [x] overviewAsideFor passes `icon`; node tests/organisation-card.spec.mjs
- [x] BlockNote draws the icon before the title; tokens for size, gap, colour; `ShieldCheck` in menuIcons
- [x] mijn-kvk: icon and link on "Zo herken je KVK"
- [x] compdiff kvk-PtHome: "Zo herken je KVK" title inset 57
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development (+ #3836, #3837), dossiq, pipelinq, buildiq development, thematiq development a9b9874 with the kvk set applied, dossiq's four Handelsregister packages, `openregister:example-set:install kvk`, `portaliq:example-site:install mijn-kvk`, Fenna's account, tasks, branch case and messages as workspace-demo demos/kvk/snapshot/seed.sh makes them, compdiff (design-system bbb00bc) with the kvk.tsv rows (--ds kvk --chrome). kvk-PtHome "Zo herken je KVK": title inset 57 / 57, 0 flags.
