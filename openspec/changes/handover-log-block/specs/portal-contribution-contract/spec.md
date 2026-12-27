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

#### Scenario: One row fails
- **GIVEN** the same note
- **WHEN** the call for one row is refused with 404
- **THEN** the lines of the other rows are drawn and no error replaces them

#### Scenario: Nothing logged yet
- **GIVEN** the same note with an `emptyText`
- **WHEN** every call answers an empty `results`, or the block has no rows
- **THEN** the note draws its `emptyText` and no list

#### Scenario: A sensitive action is refused
- **GIVEN** a note naming `log: {action: revealCredential, rowField: itemId}`
- **WHEN** the portal's notes are read
- **THEN** the log is left out and no call is made

#### Scenario: The logged action gets no row button
- **GIVEN** a block whose row actions are `revealCredential`, `credentialLog` and `confirmCredential`, and a note on it naming `log: {action: credentialLog, rowField: itemId}`
- **WHEN** the block's table is drawn
- **THEN** each row shows the buttons of `revealCredential` and `confirmCredential` only, and `credentialLog` is read for the note's log
