# Tasks
- [x] Sign-in inset tokens with the signed-in content's as fallback
- [x] Opt-in full-bleed band (style query)
- [x] node tests/sign-in-edge-and-full-bleed-band.spec.mjs; headless check: band 1440 with rows at x 114, defaults unchanged
- [x] thematiq kvk: `--nldesign-website-band-full-bleed: on`, sign-in inset 0 / 0
  - Done: thematiq development a9b9874 css/tokens/kvk.css carries `--nldesign-website-band-full-bleed: on`, `--nldesign-website-account-signin-inset: 0` and `--nldesign-website-account-signin-padding-block-start: 0`; checked 6 Dec 2026 (live-3).
- [x] compdiff kvk-PtStart band width 1440, title inset 114; kvk-PtSignIn title x 114, y 216, cards 724
  - Measured 6 Dec 2026 (live-3): NC 34 + PostgreSQL 16, php -S, OpenRegister main, portaliq development d6a557f9 (+ this PR), buildiq development, thematiq development a9b9874 with the kvk set applied (`thematiq:theme:set kvk --sync-core`, set confirmed, KVK logo), `portaliq:example-site:install mijn-kvk`, compdiff (design-system bbb00bc) with the rows of workspace-demo .github/compdiff/kvk.tsv (--ds kvk --chrome --login none). kvk-PtStart: band 1440 wide, title inset 114 / 114. kvk-PtSignIn: 0 flagged components, title x 114 / 114, y 215 / 216, sign-in card 724 / 724. This PR also lets the light ground meet the footer (footer at 1086 / 1083, was 1194).
