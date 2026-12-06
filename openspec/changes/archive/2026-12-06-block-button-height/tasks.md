# Tasks
- [x] token on `.nl-note-block__button` and `.pq-signin__block-button`, 44px fallback
- [x] node test tests/site-look/block-button-height.spec.mjs
- [x] kvk set value 48px (thematiq)
- [x] compdiff kvk-PtStart and kvk-PtSignIn: button "Bel of chat" h 48
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development d6a557f9 (+ this PR), buildiq development, thematiq development a9b9874 with the kvk set applied (`thematiq:theme:set kvk --sync-core`, set confirmed, KVK logo), `portaliq:example-site:install mijn-kvk`, compdiff (design-system bbb00bc) with the rows of workspace-demo .github/compdiff/kvk.tsv (--ds kvk --chrome --login none). "Bel of chat" 48 / 48 high on kvk-PtStart and on kvk-PtSignIn.
