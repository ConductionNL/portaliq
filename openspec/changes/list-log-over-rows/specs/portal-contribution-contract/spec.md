## ADDED Requirements

### Requirement: A list page may show one log over its rows

A collection whose `source` names a `log` MAY be shown on its list page with one log over its rows.
The own area SHALL read the log of the first rows of the list, at most six, through that `log`
action with each row's id, as a record page reads one row's log. It SHALL merge the lines of every
log it read, newest first by their moment, a line without a moment after every dated line, and keep
at most the block's limit. A row whose log cannot be read SHALL be left out; when no log could be
read, the block SHALL NOT be drawn.

#### Scenario: The Logboek over the handovers
- **GIVEN** portal `mijn-commonground` whose access details list shows keepiq's `credentialHandovers` with `source.log: {action: credentialLog, rowField: itemId}`
- **WHEN** the API key's log holds "Verstuurd" on 10 December and "Bekeken" on 12 December, and the SMTP password's log "Rotatie gevraagd" on 11 December
- **THEN** the Logboek reads "Bekeken", "Rotatie gevraagd", "Verstuurd", in that order
- @e2e exclude covered by tests/rows-log.spec.mjs 'the logs of the rows merge newest first, an undated line last' (node)

#### Scenario: A limit and nothing read
- **GIVEN** the same list
- **WHEN** the logs hold more lines than the limit, or no log could be read
- **THEN** the Logboek keeps the newest lines up to the limit, or is not drawn
- @e2e exclude covered by tests/rows-log.spec.mjs 'the merged log keeps at most the limit, and nothing read gives null' (node)

#### Scenario: Only the first rows, a failed read left out
- **GIVEN** a list of eight handovers, one of whose logs answers 429
- **WHEN** the Logboek is read
- **THEN** the log of the first six rows is asked, and the lines of the failed one are left out
- @e2e exclude covered by tests/rows-log.spec.mjs 'the log is read for the first rows only, and a failed read is left out' (node)
