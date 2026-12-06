# Tasks
- [x] site-theme.css reads `--nldesign-website-nav-padding-inline` on the menu items
- [x] site-theme.css reads `--nldesign-website-nav-bar-bleed` and `--nldesign-website-nav-bar-min-width` on the header menu
- [x] thematiq kvk set: the values (separate PR)
  - Done: thematiq development a9b9874 css/tokens/kvk.css carries `--nldesign-website-nav-padding-inline: 14px`, `--nldesign-website-nav-bar-bleed` and `--nldesign-website-nav-bar-min-width`; checked 6 Dec 2026 (live-3).
- [x] compdiff kvk Pt boards: the tab strip pairs (1440x54 at 0,114)
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development d6a557f9 (+ this PR), buildiq development, thematiq development a9b9874 with the kvk set applied (`thematiq:theme:set kvk --sync-core`, set confirmed, KVK logo), `portaliq:example-site:install mijn-kvk`, compdiff (design-system bbb00bc) with the rows of workspace-demo .github/compdiff/kvk.tsv (--ds kvk --chrome --login none). The tab strip pairs on kvk-PtStart and kvk-PtSignIn: 1440 wide at 0,114, 0 flags (52 high against the board's 54, under the flag threshold).
