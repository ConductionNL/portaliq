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

### Requirement: A note may name the distinct values of a field over its rows

A note's count MAY carry `names: {field}` instead of a number: its placeholder SHALL then read the
distinct values the rows' `field` holds (a text, or a list of texts), in the order they first
appear, joined as a list in the page language ("Anna, Bram en Cor"; "Anna, Bram and Cor"). A count
with `where` or `since` names only over the rows it takes. With no names it SHALL read '–'. A
`names` part without a field name SHALL leave the whole count out.

#### Scenario: Who may view the access details
- **GIVEN** portal `mijn-commonground` whose "Wie mag bekijken" note counts `recipients` with `names: {field: recipients}` over keepiq's `credentialHandovers`
- **WHEN** the handovers name Anna de Wit and Bram Smit as recipients
- **THEN** the note reads "Beheerders van je omgeving: Anna de Wit en Bram Smit.", and in English "The administrators of your environment: Anna de Wit and Bram Smit."
- @e2e exclude covered by tests/block-note-above.spec.mjs 'Mijn Commonground names who may view, from the recipients of the handovers, nl and en' (node)

#### Scenario: Names once each, and none
- **GIVEN** rows that repeat a name, hold an empty value or hold no name
- **THEN** each name reads once in its first place, and a count without names reads '–'
- @e2e exclude covered by tests/block-note-above.spec.mjs 'names are distinct, keep their first order and read – when there are none' (node) and PortalBlockNotesTest::testANamesCountIsKeptWithAFieldName
