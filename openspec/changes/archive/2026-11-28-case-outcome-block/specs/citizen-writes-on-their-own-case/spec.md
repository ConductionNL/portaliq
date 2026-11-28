## ADDED Requirements

### Requirement: A case page may place the outcome as its own block (REQ-COC-003)

A `citizenCase` block that declares `display: outcome` SHALL render only the outcome of REQ-COC-001, under the heading "Uitkomst", so a contributed case page can place it above its own steps block. For a running case, a case that is still loading or a case that is not the resident's, the block SHALL render nothing. The full case screen and a block with `display: actions` SHALL keep their rendering.

#### Scenario: The closed Woo request on the Zuiddrecht site
- **GIVEN** dossiq's case page mounts `{type: citizenCase, collection: mijnZaken, display: outcome}` above its steps block
- **AND** Sanne de Vries's Woo request has ended with `resultPublicLabel` "Deels openbaar gemaakt" and an explanation
- **WHEN** she opens the case
- **THEN** "Uitkomst", "Deels openbaar gemaakt" and the explanation show above "Waar staat uw aanvraag?"
- **AND** the block shows no status, documents or withdraw button
- @e2e exclude Rendering rule; pinned by tests/zuiddrecht-resident-boards.spec.mjs and walked live (dossiq case-page-shows-the-outcome 2.1)

#### Scenario: A running case
- **GIVEN** a running case
- **WHEN** a block with `display: outcome` renders
- **THEN** it renders nothing
- @e2e exclude Rendering rule; pinned by tests/zuiddrecht-resident-boards.spec.mjs
