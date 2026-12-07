# Tasks
- [x] `textOwnRow(way)` in SignInPage.vue; line after the head on a page with blocks, without a mark
- [x] node test on the template
- [x] compdiff kvk-PtSignIn: card "Met je KVK-account" content.gapBelowTitle 14
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development d6a557f9 (+ this PR), buildiq development, thematiq development a9b9874 with the kvk set applied (`thematiq:theme:set kvk --sync-core`, set confirmed, KVK logo), `portaliq:example-site:install mijn-kvk`, compdiff (design-system bbb00bc) with the rows of workspace-demo .github/compdiff/kvk.tsv (--ds kvk --chrome --login none). kvk-PtSignIn "Met je KVK-account": gapBelowTitle 14 / 14, 0 flags (the page 0 flagged components).
