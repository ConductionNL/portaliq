# Tasks: hero aside

- [x] 1. `HeroBlock.vue`: `aside` and `asideImage`.
- [x] 2. `css/site-theme.css`: two columns, card, photo, clip-path token.
- [x] 3. `tests/site-look/hero-aside.spec.mjs`; pixel baseline updated.
- [x] 4. learniq declares the academy and Esdoornveen asides (FIX-L): `aside` in `lib/Settings/portals/training.json`, `asideImage` in `lib/Settings/portals/mbo.json`.
- [x] 5. Live check next to the academy and Esdoornveen home boards.
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, learniq and thematiq development, learniq example sets po, vo, mbo and training, each portal on its designed thematiq set. At 1440 the academy's "Eerstvolgende cursusdagen" stands in one card beside the hero text (aside left 792 px, width 512 px; the list inside draws no frame of its own), and Esdoornveen's photo label stands beside the text with the clipped corner, both as warmtepompacademie/Home and esdoornveen/Home draw them. At 390 both asides stack below the text in one column (left 16 px, width 358 px). Board differences outside this change: the course rows read English until the instance language is Dutch (learniq's server strings follow the request language; with `default_language nl` they read "1 dag · basis", "6 plekken vrij" as drawn); the academy's "Medewerkers inschrijven" has no chevron and its "U oefent op echte opstellingen" band has no photo or grey band (learniq declarations and grid bands).
