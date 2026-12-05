# Tasks

- [x] 1. `nlList` `display: checks`
- [x] 2. `nlQuickTasks` `look: tiles` with a `text` per task
- [x] 3. `nlNote` `tone` and `buttons`
- [x] 4. `nlSignIn` `noteLink` and the card's measure tokens
- [x] 5. Band padding, grid gap and stack gap as set tokens with today's values as defaults
- [x] 6. The `mijn-kvk` start page after board kvk/PtStart
- [x] 7. Measure kvk-PtStart with compdiff on workspace-demo and fix the flags
  - 5 Dec 2026 (dossiq-3, overflow), sandbox Nextcloud 34.0.6 + PostgreSQL 16.16, OpenRegister main 3944b400,
    thematiq and portaliq development, `occ portaliq:example-site:install mijn-kvk`, design-system main 2dd8079
    (board fresh), `compdiff --board kvk-PtStart --url '/index.php/apps/portaliq/site?portal=mijn-kvk' --login none`:
    10 flagged components before, 4 after; the six tiles and both note blocks measure clean (0 flags, 0% crop).
  - Fixed: the title and lead now take the kvk set's website sizes (44px; 18px light on 1.6 lines, at most 600px),
    which the set's own Utrecht values had overridden; the task heading 32px and tile names 20px (the designed-header
    26px/18px rule now skips the tile look); the sign-in card's text light 15px, its button magenta and square, the
    note's link on the note's line; `nlLink` `chevron` draws the board's chevron before "Lees meer over Mijn KVK".
    Tokens in thematiq's kvk set (thematiq PR of the same name).
  - Left, not this board's: the 4 remaining flags are the header (PtHeader: 19px taller on the board, so every top
    edge sits 19px lower) and the footer (PtFooter: font and columns), plus the band read as a 1640px border (how
    the band paints full width, no visible difference).
