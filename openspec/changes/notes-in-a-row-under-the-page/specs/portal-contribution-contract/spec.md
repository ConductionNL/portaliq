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

### Requirement: A tab count may take the set's shape and a warning tone

A collection's tab count MUST read its shape and size from the set's tokens
(`--nldesign-website-tab-count-clip-path`, `-min-width`, `-padding-inline`,
`-border-radius`, `-line-height`), the open tab's count its colours from
`-active-background` and `-active-color`. A tab MAY say `tone: warning`; its
count then wears `-warning-background` and `-warning-color`. Any other tone
MUST be left out.

#### Scenario: diamond counts on the ticket tabs

- **GIVEN** mijn-commonground's diamond tokens and `tone: warning` on the tab 'Wacht op jou'
- **WHEN** Sanne opens the tickets page
- **THEN** the open tab's count is a navy diamond and the count of 'Wacht op jou' a yellow diamond
- @e2e exclude covered by tests/tab-count-tone.spec.mjs (node) and the signed-in render in the PR body

#### Scenario: an unknown tone

- **GIVEN** a tab with `tone: loud`
- **THEN** the projected tab has no tone
- @e2e exclude covered by PortalBlockLayoutTabsTest::testATabKeepsAWarningToneForItsCount (phpunit)

### Requirement: A note card may take its padding, radius and sizes from the set

A side-column or foot note's card MUST read its padding, gap, corner radius,
title size and text size from the set's tokens
(`--nldesign-website-note-aside-padding`, `-gap`, `-border-radius`,
`-title-font-size`, `-text-font-size`); unset, it draws as before.

#### Scenario: the tighter cards under the ticket box

- **GIVEN** mijn-commonground's note-aside tokens (16px title, 20px 24px padding, 6px radius)
- **WHEN** Sanne opens the tickets page
- **THEN** the three cards under the ticket box draw with a 16px title, as the board does
- @e2e exclude covered by tests/tab-count-tone.spec.mjs (node) and the signed-in render in the PR body
