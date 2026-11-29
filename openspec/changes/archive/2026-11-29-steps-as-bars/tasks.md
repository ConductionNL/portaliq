# Tasks: steps as bars

- [x] 1. `ListBlockNormaliser` keeps `display: bars` on a steps block.
- [x] 2. `ProcessSteps.vue` bars; `StepsBlock.vue` hands the display on.
- [x] 3. Tests.
- [x] 4. learniq declares `display: "bars"` (FIX-L): `StudentPortalPages::stepBlocks()` on the placement page.
- [x] 5. Live check next to the Esdoornveen placement board.
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, learniq and thematiq development, learniq example set mbo with the esdoornveen set, signed in as Milan de Groot (mbo-student-251), page "Mijn stageplaats" beside esdoornveen/Detail. "Waar sta je?" draws five bars in a row: two done in the primary colour, "Tussenbeoordeling" current in the accent colour with `aria-current="step"`, two to come in grey, each name with one line under it.
  - Found and fixed: the current bar carried learniq's visit narrative ("Tussenbeoordeling om 10.00 uur bij Bakker Techniek BV. Milan en Petra Bakker vullen ...") under it, the text of the "Volgende stap" card above, where the board draws only the day. `lineOf()` now gives a current step with a date its day; spec amended with the scenario "The current step shows its day"; test in `tests/site-look/steps-as-bars.spec.mjs` (red before, green after); live it reads "1 december 2026".
  - Outside this change: the lines carry the year ("28 oktober 2026") where the board writes "9 september" (the site's date-in-words rule), and the board puts the bars and the hours in one card, the page draws "Mijn BPV-uren" as its own section (learniq's page layout).
