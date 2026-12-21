## ADDED Requirements

### Requirement: A portal may place notes in a row under the page

A portal's `blockNotes` entry MAY say `place: foot`. Such a note MUST stand
as a card in one row of cards under the page's blocks, across the full width,
in the portal's order, matched to the blocks on the page as a side-column
note is. On a narrow screen the cards MUST stand one under the other. A page
whose notes are all in that row MUST NOT draw a side column for them.

#### Scenario: three cards under the ticket box

- **GIVEN** mijn-commonground's notes 'Storingen en onderhoud', 'Reactietijden' and 'Zelf oplossen' on pipelinq's `clientRequests` with `place: foot`
- **WHEN** Sanne opens the tickets page
- **THEN** the ticket list runs across the full width and the three cards stand side by side under it
- @e2e exclude covered by tests/foot-notes.spec.mjs (node) and the signed-in render in the PR body

#### Scenario: the server keeps the place

- **GIVEN** a note with `place: foot`
- **THEN** the projected note keeps `place: foot`
- @e2e exclude covered by PortalBlockNotesTest::testANoteForTheRowUnderThePageKeepsItsPlace (phpunit)

#### Scenario: a foot note is not a side-column note

- **GIVEN** a note with `place: foot` for a block on the page
- **THEN** it is not among the side-column notes and not drawn under its block
- @e2e exclude covered by tests/foot-notes.spec.mjs (node)
