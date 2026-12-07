# Tasks
- [x] T01 site-theme.css: own-area button tokens on `.utrecht-button-link--secondary-action`, fallbacks the link's own
- [x] T02 site-theme.css: the same for `.utrecht-button-link--primary-action`
- [x] T03 site-theme.css: the plain face style query covers both link variants
- [x] T04 verify: headless chromium mock, tokens set (square 2px #aa418c 500, padding 24) and unset (unchanged)
- [x] T05 measure kvk-PtMessages ("Naar de zaak") on a runner
  - Measured 6 Dec 2026 (dossiq-5): NC 34.0.6 + PostgreSQL 16.15 (php -S), OpenRegister main bd5fef94, portaliq development de73ef2, dossiq 312c77c7, thematiq fe1c0e6 (kvk set), buildiq 33d3951; Handelsregister packages, `portaliq:example-site:install mijn-kvk`, `openregister:example-set:install kvk --daily`, then workspace-demo demos/kvk/snapshot/seed.sh's Fenna blocks (business account, overview case and requests, six messages). compdiff on design-system main with the kvk.tsv rows (`--ds kvk --chrome`). kvk-PtMessages: Naar de zaak is the own-area secondary button link, square, 2 px #aa418c border, weight 500, 24 px padding, as the board; no flag on it.
