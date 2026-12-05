## MODIFIED Requirements

### Requirement: A portal may lay out the blocks an app contributes

An entry MAY also name `blockTogether` (a boolean): true names only the `documents` block that gathers several rows' papers in one card (`together`), false only one that does not; an entry without it names either, as before.

#### Scenario: Mijn Zuidwaard's invoices in two columns as board zuidwaard/PtInvoices
- **GIVEN** portal `mijn-zuidwaard` lays out shillinq's page `salesInvoices`: the invoice list aside under "Al je facturen", the documents block with `blockTogether: true` aside under "Betaalbewijzen", and a note "Vragen over een factuur?" aside
- **WHEN** Wilma Brands opens Facturen on a wide screen
- **THEN** the open invoice with its pay card and its own papers stands in the main column
- **AND** "Al je facturen", "Betaalbewijzen" and "Vragen over een factuur?" stand in the side column
