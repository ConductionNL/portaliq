## ADDED Requirements

### Requirement: A table badge may be filled per value

A collection table's badge cell SHALL take its fill from the token
`--nldesign-website-table-badge-<value>-background` and its text colour from
`--nldesign-website-table-badge-<value>-text-color`, where `<value>` is the
cell's value as a class-safe word. Without those tokens the badge SHALL have
no fill and the text colour around it.

#### Scenario: A paid invoice
- **GIVEN** mijn-commonground sets the paid background to pale green and its text colour to green
- **WHEN** a client opens the invoices page
- **THEN** a paid invoice's status reads "Betaald" in green in a pale green pill

#### Scenario: No tokens
- **GIVEN** a portal without badge fill tokens
- **WHEN** a table draws a badge column
- **THEN** the badge has no fill, as before
