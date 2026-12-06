# Tasks
- [x] QuickTiles.vue reads `--nldesign-website-quick-tile-label-font-family`
- [x] GreetingBlock.vue reads `--nldesign-website-account-greeting-line-height` on its h1
- [x] site-theme.css reads `--nldesign-website-account-content-padding-block-start` on `.pq-account__content`
- [x] thematiq kvk set: the values (separate PR)
  - Done: thematiq development a9b9874 css/tokens/kvk.css carries `--nldesign-website-account-content-padding-block-start: 24px`, `--nldesign-website-account-greeting-line-height: 43.2px` and the quick tile label font; checked 6 Dec 2026 (live-3).
- [x] compdiff kvk-PtHome: tile title, greeting line box and title y no longer flagged
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development (+ #3836, #3837), dossiq, pipelinq, buildiq development, thematiq development a9b9874 with the kvk set applied, dossiq's four Handelsregister packages, `openregister:example-set:install kvk`, `portaliq:example-site:install mijn-kvk`, Fenna's account, tasks, branch case and messages as workspace-demo demos/kvk/snapshot/seed.sh makes them, compdiff (design-system bbb00bc) with the kvk.tsv rows (--ds kvk --chrome). kvk-PtHome: greeting titleY 242 / 242 on the 43.2 / 43.2 line box; the six tiles' titles inset 85 / 85 on the 24 / 24 line, 0 flags each.
