# Tasks

- [x] 1. Project the new fields (`PortalSignInText`) and document them in the register schema
- [x] 2. The account's fields in the page (`PasswordSignIn`), posting to the instance's own sign-in
- [x] 3. The card of ways not offered here, the blocks column, the ground
- [x] 4. `mijn-kvk` sign-in page after board kvk/PtSignIn, in Dutch and English
- [x] 5. Node spec `tests/password-sign-in.spec.mjs`
- [x] 6. PHP unit test for the new projection
  - 5 Dec (portaliq, overflow): `PortalSignInTextTest` covers ground, unavailable card and blocks (already there) and now the password form fields, `icon: none` and `breadcrumb: false`; 9 tests, 34 assertions OK.
- [x] 7. Measure kvk-PtSignIn and fix the flags
  - 5 Dec (portaliq, overflow): compdiff kvk-PtSignIn on NC 34 + PostgreSQL 16, mijn-kvk example site, `--login none`: 4 flagged before, 2 after. Fixed: title 36 -> 44px and its offset (band padding 32 -> the set's 48/56), card titles 24 -> 22px, card lines 18 -> 15px with 10px above, form and buttons 20px below, field gap 6px, the light ground runs on to the footer (88px white gap gone). Left: the account card's `gapBelowTitle` (compdiff counts the line under the title as part of the head wrapper; drawn 10px as on the DigiD card, which measures clean) and the footer `Contact` card (board kvk/PtFooter).
