# Tasks

- [x] 1. `utilityTools` and `otherLanguagesOnly` on the header block
- [x] 2. `stripePlacement: top`
- [x] 3. `lockup`
- [x] 4. Masthead, utility and menu measures as set tokens with today's fallbacks
- [x] 5. `mijn-kvk` declares the header block
- [x] 6. The other language shows although the list then has one entry; utility and menu line heights as lockup tokens
- [ ] 7. Measure kvk-PtStart and kvk-PtSignIn and fix the header flags
  - 5 Dec (portaliq, overflow): measured on kvk-PtSignIn. compdiff does not pair the portal header (board kvk-PtHeader has 0 components; `--chrome` finds Nextcloud's top bar only), so the utility bar was measured by its boxes against the board: tools now end on the logo and menu column (x 1326, was 1304), the other language is a quiet text link (no underline, text colour, weight 400), the way in a text link with a 16px primary icon, weight 500. Open: the globe icon before "English" (the language nav draws none).
