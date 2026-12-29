## ADDED Requirements

### Requirement: A note may show the merged log of a block's rows

A block note in `blockNotes` MAY name `log: {action, rowField}`. The own area SHALL call the
block's endpoint action `action` once for each of the block's rows, up to ten, forwarding the row
id under `rowField`, SHALL merge the `results` arrays of the answers, order the lines by `at`
newest first and draw at most twenty as lines of time, actor name and text under the note's title
and text. A call that fails SHALL add no lines and SHALL NOT hide the lines of the other rows.
The note SHALL draw its `emptyText` when the calls answer no line. A malformed `log` (no `action`,
or a `rowField` that is not a field name) SHALL be left out. The action SHALL be read through the
relay as any endpoint action; a `sensitive` action SHALL NOT be accepted for a log.

#### Scenario: One log for the environment
- **GIVEN** portal `mijn-commonground` with a note for keepiq's `credentialHandovers` naming `log: {action: credentialLog, rowField: itemId}`
- **WHEN** two handovers answer three and two log lines
- **THEN** the block draws the five lines newest first, each with its time, actor and text, followed by the closing line "Dit logboek is hetzelfde als wat het platform ziet. Niets meer, niets minder." (English: "This log is the same as what the platform sees. Nothing more, nothing less.")
- @e2e exclude needs a signed-in own area with keepiq's handovers answering; asserted by tests/handover-log.spec.mjs (merge, order, cap) and the signed-in render at 1440 and 390 tracked as task 2.1

#### Scenario: One row fails
- **GIVEN** the same note
- **WHEN** the call for one row is refused with 404
- **THEN** the lines of the other rows are drawn and no error replaces them
- @e2e exclude a refused call per row needs the relay to answer 404 for one row; asserted by tests/handover-log.spec.mjs (a refusal or a throw adds nothing)

#### Scenario: Nothing logged yet
- **GIVEN** the same note with an `emptyText`
- **WHEN** every call answers an empty `results`, or the block has no rows
- **THEN** the note draws its `emptyText` and no list
- @e2e exclude the empty state needs a block with no rows or empty answers; asserted by tests/handover-log.spec.mjs (nothing logged: no line) and LogLines.vue drawing `emptyText`

#### Scenario: A sensitive action is refused
- **GIVEN** a note naming `log: {action: revealCredential, rowField: itemId}`
- **WHEN** the portal's notes are read
- **THEN** the log is left out and no call is made
- @e2e exclude the refusal happens before any call is made; asserted by tests/handover-log.spec.mjs (a sensitive action is refused)

#### Scenario: The logged action gets no row button
- **GIVEN** a block whose row actions are `revealCredential`, `credentialLog` and `confirmCredential`, and a note on it naming `log: {action: credentialLog, rowField: itemId}`
- **WHEN** the block's table is drawn
- **THEN** each row shows the buttons of `revealCredential` and `confirmCredential` only, and `credentialLog` is read for the note's log
- @e2e exclude row buttons depend on keepiq's declared actions; asserted by tests/handover-log.spec.mjs (the action a note shows as its log gets no button)

### Requirement: A note above its block may draw its rows as cards
A block note with `display: cards` MUST split its lines like `rows` (the words before ` | ` as the head, the words after it under it) and MUST draw each row as a card, the cards side by side across the column and wrapping under each other on a narrow screen. An unknown display MUST be dropped.

#### Scenario: How it works as three cards
- **GIVEN** mijn-commonground's note on keepiq's `credentialHandovers` with `at: top`, `display: cards` and the lines "Eén keer bekijken | ...", "Wat het platform ziet | ..." and "Kwijt of twijfel | ..."
- **WHEN** the access details page is opened at 1440 px
- **THEN** the three cards stand side by side above the list, before the summary line, and not in the side column
- @e2e exclude placement at 1440 px needs a signed-in own area; asserted by tests/block-note-cards.spec.mjs, with the signed-in render tracked as task 2.1

#### Scenario: Cards on a phone
- **GIVEN** the same note
- **WHEN** the page is 390 px wide
- **THEN** the cards stand under each other and nothing overflows the screen
- @e2e exclude layout at 390 px needs a signed-in own area; asserted by tests/block-note-cards.spec.mjs (auto-fit grid that wraps), with the signed-in render tracked as task 2.1
