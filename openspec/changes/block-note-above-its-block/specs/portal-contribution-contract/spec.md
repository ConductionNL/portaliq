## ADDED Requirements

### Requirement: A portal may place a note above a contributed block

A note in `blockNotes` without a `place` MAY say `at: top`. The own area SHALL then draw it above
the collection block or detail card it names instead of under it; a note without `at`, or with
another value, SHALL stand under its block as before. A block note MAY declare `counts` over the
rows of its block, with the same shape as a side-column note's counts; such a note SHALL NOT be
drawn while those rows are unknown, so it never shows a number it cannot vouch for.

#### Scenario: The summary line over the access details
- **GIVEN** portal `mijn-commonground` with a note for keepiq's `credentialHandovers`, `at: top`, counting the rows with status `sent`, `rotation_requested` and `expired`
- **WHEN** a client employee with two handovers ready, one rotation requested and one expired opens Toegangsgegevens
- **THEN** "Staat klaar: 2 · Rotatie loopt: 1 · Verlopen: 1" stands above the list, as board commonground/PtCredentials draws the summary line
- @e2e exclude covered by tests/block-note-above.spec.mjs 'Mijn Commonground counts what waits, rotates and expired above the access details, nl and en' (node)

#### Scenario: In English the line reads its English words
- **GIVEN** the note carries `translations.en`
- **WHEN** the page is in English
- **THEN** it reads "Ready: 2 · Rotation running: 1 · Expired: 1"
- @e2e exclude covered by tests/block-note-above.spec.mjs 'Mijn Commonground counts what waits, rotates and expired above the access details, nl and en' (node)

#### Scenario: Rows not yet known
- **GIVEN** the same note
- **WHEN** the list's rows have not loaded or failed to load
- **THEN** no summary line is drawn
- @e2e exclude covered by tests/block-note-above.spec.mjs 'the line is not drawn while the rows are unknown' (node)

#### Scenario: A note without `at` stays under its block
- **GIVEN** a block note without `at`, or with `at: bottom`
- **WHEN** its block is on the page
- **THEN** the note stands under the block, as before
- @e2e exclude covered by tests/block-note-above.spec.mjs 'a note without `at` stands under its block, as before' (node) and PortalBlockNotesTest::testANoteAboveItsBlockKeepsItsPositionAndCounts
