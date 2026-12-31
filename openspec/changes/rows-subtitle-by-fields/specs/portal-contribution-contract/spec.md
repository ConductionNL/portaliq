## ADDED Requirements

### Requirement: A list may pick a row's sub line by more fields than its status

A list's `rows` MAY declare `subtitleTemplateFields`, a list of field names.
The portal SHALL use the `subtitleTemplates` entry for the value of the first
listed field whose value has an entry, and `subtitleTemplate` when none has.
Without `subtitleTemplateFields` the status field SHALL pick, as before. The
server SHALL keep at most four field names, each once, and drop anything that
is no field name.

#### Scenario: A ticket a team reported names the team
@e2e exclude covered by tests/rows-subtitle-by-fields.spec.mjs (node): an in-progress ticket with reporterKind team reads 'T-2026-0420 · vraag van Team Communicatie'.

- **GIVEN** an open-tickets list with `subtitleTemplateFields` ["reporterKind", "status"] and a `team` entry "{reference} · vraag van {reporterName}"
- **AND** ticket T-2026-0420, in progress, reported by "Team Communicatie" with `reporterKind` "team"
- **WHEN** the list shows it on a Dutch page
- **THEN** its sub line reads "T-2026-0420 · vraag van Team Communicatie"

#### Scenario: Without a matching value the status still picks
@e2e exclude covered by tests/rows-subtitle-by-fields.spec.mjs (node): a ticket without reporterKind awaiting the customer reads its awaiting_customer line.

- **GIVEN** the same list and a ticket awaiting the customer, reported by a contact
- **WHEN** the list shows it
- **THEN** its sub line is the `awaiting_customer` entry
