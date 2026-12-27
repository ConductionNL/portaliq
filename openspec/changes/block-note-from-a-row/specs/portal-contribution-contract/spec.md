## ADDED Requirements

### Requirement: A note above a block may be filled from the first row that matches

A block MAY carry several notes in `blockNotes`: the own area SHALL draw every note with
`at: top` above the block in the portal's order, and the first other note under it. A note at a
block with `fromRecord: true` MAY name `fromRow: {field, in}`. The own area SHALL fill it from the
first of the block's rows whose `field` is one of `in`, as a note is filled from the open record:
`{field}` placeholders, dates in words, a line whose value is empty left out. A button such a note names (`action`) SHALL open the block's
row action of that name for the row the note was filled from. Such a note SHALL NOT
be drawn while the rows are unknown or when no row matches. A malformed `fromRow` SHALL be left out.

#### Scenario: Staat klaar above the access details
- **GIVEN** portal `mijn-commonground` with a note "Staat klaar" for keepiq's `credentialHandovers`, `at: top`, `fromRecord`, `fromRow: {field: status, in: [sent]}`
- **WHEN** the first handover with status `sent` is "API-sleutel", expiring on 30 December 2026
- **THEN** above the list stands "Staat klaar" with "API-sleutel, verloopt" and that date, and the warning to open the password vault first; in English "Ready", "API-sleutel, expires" and the date
- @e2e exclude covered by tests/block-note-above.spec.mjs 'Mijn Commonground highlights the first handover that waits above the list, nl and en' (node)

#### Scenario: View it from the highlight
- **GIVEN** the "Staat klaar" note names `action: revealCredential` with the label "Nu bekijken"
- **WHEN** the client employee presses "Nu bekijken"
- **THEN** keepiq's row action `revealCredential` opens for the handover the note was filled from, as that row's own button opens it; when the block offers no such row action, the button opens nothing
- @e2e exclude covered by tests/block-note-above.spec.mjs 'the highlight offers to view the waiting value, through the row action of that row' (node); the reveal dialog itself needs a signed-in client stack

#### Scenario: Nothing waits
- **GIVEN** the same note
- **WHEN** no handover has status `sent`, or the rows have not loaded
- **THEN** no highlight is drawn
- @e2e exclude covered by tests/block-note-above.spec.mjs 'no highlight without a waiting row, or while the rows are unknown' (node) and PortalBlockNotesTest::testANoteFromARowKeepsItsFilter

#### Scenario: Several notes at one block
- **GIVEN** two notes with `at: top` and one without, for the same block
- **THEN** both stand above the block in the portal's order and the third under it
- @e2e exclude covered by tests/block-note-above.spec.mjs 'a block keeps every note placed at it: both above, and one under' (node)
