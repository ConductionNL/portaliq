## ADDED Requirements

### Requirement: The step a record head button opens is headed in the page language

When a record head button runs a row action on the open record, the step it opens SHALL be headed with the button's own label in the page language. A button without a label SHALL leave the action's own label as the heading.

#### Scenario: The step reads in the page language

- **GIVEN** the Mijn Conduction ticket head with the `resolveRequest` button, labelled "Zet op opgelost" and in English "Mark as resolved"
- **WHEN** a client reading the page in English presses the button on a ticket that is in progress
- **THEN** the step that opens is headed "Mark as resolved"
- @e2e exclude covered by tests/record-head.spec.mjs 'head step: the step a head button opens is headed in the page language (ConductionNL/portaliq#5343)' (node)

#### Scenario: Dutch is unchanged

- **GIVEN** the same head
- **WHEN** a client reading the page in Dutch presses the button
- **THEN** the step is headed "Zet op opgelost"
- @e2e exclude covered by tests/record-head.spec.mjs 'head step: the step a head button opens is headed in the page language (ConductionNL/portaliq#5343)' (node)
