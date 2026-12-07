# Tasks

- [x] T1 blockNotes.js: display `person` (filledPersonLine, initialsOf, person shape, no person no note) and `action`
- [x] T2 PortalBlockNotes.php: keeps display `person`, keeps `action` (and the label) when the note has no route
- [x] T3 BlockNote.vue draws the person and the action button, tokens with board fallbacks; ContributionPage opens the
  head button's call to action and drops an action no head button opens
- [x] T4 register 0.196.0, portal 0.86.0: display enum `person`, `action`
- [x] T5 mijn-kvk: "Behandeld door" as a person note with "Vraag stellen"
- [x] T6 tests: block-note-person.spec.mjs, PortalBlockNotesTest, PortaliqRegisterConfigTest
- [x] T7 measure kvk-PtStatus with dossiq >= 39f730df (handler public name) and this branch (lane KPS)
  live-9 7 Dec: Mijn KVK HR-2026-0412 as Fenna at 1440 (NC 34 + PG 16, OR main, dossiq development with #8760). Tile 40, initials 14/700, name 15/500 ink, team line 14/300 #757575, sentence 14/300 #757575, button 40 outlined: 0 diffs with board kvk/PtStatus after this PR (were team 15/400, sentence 16/400 black, button 48).
