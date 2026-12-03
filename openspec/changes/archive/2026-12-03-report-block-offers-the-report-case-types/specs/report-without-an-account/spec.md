# report-without-an-account delta: report-block-offers-the-report-case-types

## ADDED Requirements

### Requirement: A report block offers the case types the apps declare (REQ-RWA-008)

A contribution MAY declare `reportCaseTypes`, a list of `{id, label,
register?, schema?}`: the case types the app takes a report filed without
an account on. The anonymous contributions answer SHALL carry the
well-formed entries (a non-empty id and label, each id once) and SHALL drop
the rest. When an author places a report block, the page designer SHALL
offer those case types in a picker, and a choice SHALL set the block's
`caseType`, `register` and `schema` together. Without a declaring app the
case type stays a text field. The list is configuration only: a filed
report is still checked against the case type's own declaration.

#### Scenario: An author picks the report case type
- **GIVEN** dossiq declares "Melding van een vermoeden van een misstand" in `reportCaseTypes`
- **WHEN** an author places a report block in the page designer
- **THEN** the case type field is a picker offering it, and choosing it sets the block's case type, register and schema
- @e2e exclude a designer field fed by a contribution; covered by node `tests/report-case-types.spec.mjs` and PHPUnit `ReportCaseTypesNormaliserTest`

#### Scenario: A malformed entry is not offered
- **GIVEN** a contribution whose `reportCaseTypes` holds an entry without an id
- **WHEN** the anonymous contributions answer is built
- **THEN** that entry is left out, and a list with nothing well-formed leaves out the key
- @e2e exclude a normaliser; covered by PHPUnit `ReportCaseTypesNormaliserTest`
