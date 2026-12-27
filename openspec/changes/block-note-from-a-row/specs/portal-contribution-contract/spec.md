## ADDED Requirements

### Requirement: A note above a block may be filled from the first row that matches

A block MAY carry several notes in `blockNotes`: the own area SHALL draw every note with
`at: top` above the block in the portal's order, and the first other note under it. A note at a
block with `fromRecord: true` MAY name `fromRow: {field, in}`. The own area SHALL fill it from the
first of the block's rows whose `field` is one of `in`, as a note is filled from the open record:
`{field}` placeholders, dates in words, a line whose value is empty left out. Such a note SHALL NOT
be drawn while the rows are unknown or when no row matches. A malformed `fromRow` SHALL be left out.

#### Scenario: Staat klaar above the access details
- **GIVEN** portal `mijn-commonground` with a note "Staat klaar" for keepiq's `credentialHandovers`, `at: top`, `fromRecord`, `fromRow: {field: status, in: [sent]}`
- **WHEN** the first handover with status `sent` is "API-sleutel", expiring on 30 December 2026
- **THEN** above the list stands "Staat klaar" with "API-sleutel, verloopt" and that date, and the warning to open the password vault first; in English "Ready", "API-sleutel, expires" and the date
- @e2e exclude covered by tests/block-note-above.spec.mjs 'Mijn Commonground highlights the first handover that waits above the list, nl and en' (node)

#### Scenario: Nothing waits
- **GIVEN** the same note
- **WHEN** no handover has status `sent`, or the rows have not loaded
- **THEN** no highlight is drawn
- @e2e exclude covered by tests/block-note-above.spec.mjs 'no highlight without a waiting row, or while the rows are unknown' (node) and PortalBlockNotesTest::testANoteFromARowKeepsItsFilter

#### Scenario: Several notes at one block
- **GIVEN** two notes with `at: top` and one without, for the same block
- **THEN** both stand above the block in the portal's order and the third under it
- @e2e exclude covered by tests/block-note-above.spec.mjs 'a block keeps every note placed at it: both above, and one under' (node)
