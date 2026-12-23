## ADDED Requirements

### Requirement: A record's facts as rows must take the set's look

A fact list drawn as rows (not `pairs`) SHALL take its label column width, gap,
row padding, rule width, label face, size, capitals, letter spacing, weight and
colour, and its value size and weight from the `--nldesign-website-record-rows-*`
tokens. A token the set does not name SHALL fall back to the look the rows had
before: a label column of at least 8rem, a bold label, a 1px grey rule.

#### Scenario: Board conduction/PtTicket

- **GIVEN** mijn-conduction with its portal tokens
- **WHEN** Fatima opens ticket T-2026-0871
- **THEN** "Details" draws its labels small, in a mono face and in capitals, in a 120px column, without a rule between the rows

#### Scenario: A set without the tokens

- **GIVEN** a portal whose tokens name no `--nldesign-website-record-rows-*` entry
- **WHEN** a record's facts draw as rows
- **THEN** they look as before: bold labels in a column of at least 8rem and a grey rule under each row
