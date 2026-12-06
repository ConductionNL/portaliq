# Tasks
- [x] MijnHome.vue reads the check and side column title tokens
- [x] MijnHome.vue reads `--nldesign-website-account-aside-gap` and `--nldesign-website-account-check-intro-gap`
- [x] MijnHome.vue reads `--nldesign-website-account-aside-tint-border-width` on tinted blocks
- [x] thematiq kvk set: the values (separate PR)
  - Done: thematiq development a9b9874 css/tokens/kvk.css carries the account aside and check tokens (aside gap 10px, tint border 1px, aside title 20/24, check intro gap 16px, check title 22/26.4); checked 6 Dec 2026 (live-3).
- [x] compdiff kvk-PtHome: closing row titles no longer flagged
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development (+ #3836, #3837), dossiq, pipelinq, buildiq development, thematiq development a9b9874 with the kvk set applied, dossiq's four Handelsregister packages, `openregister:example-set:install kvk`, `portaliq:example-site:install mijn-kvk`, Fenna's account, tasks, branch case and messages as workspace-demo demos/kvk/snapshot/seed.sh makes them, compdiff (design-system bbb00bc) with the kvk.tsv rows (--ds kvk --chrome). kvk-PtHome closing row: 'Klopt je inschrijving nog?' 0 flags (title 26.4 / 26.4), 'Hulp nodig?' 0, 'Je organisatie' title 0 (its one flag is a body row: the board draws a deadline line the seed's company has no data for).
