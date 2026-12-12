## MODIFIED Requirements

### Requirement: An inbox collection names its own message fields (REQ-IMF-001)

#### Scenario: A message names its record's title beside its number
- **GIVEN** an inbox collection declaring `aboutField: caseReference` and `aboutTitleField: caseTitle`
- **AND** a message with `caseReference` LM-2026-00871 and `caseTitle` Verhuizing doorgeven
- **WHEN** the resident reads their inbox
- **THEN** the row carries `about` LM-2026-00871 and `aboutTitle` Verhuizing doorgeven, and the open message reads "hoort bij LM-2026-00871, Verhuizing doorgeven"
