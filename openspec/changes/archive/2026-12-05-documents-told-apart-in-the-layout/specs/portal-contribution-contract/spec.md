## MODIFIED Requirements

### Requirement: A portal may lay out the blocks an app contributes

An entry MAY also name `blockTogether` (a boolean): true names only the `documents` block that gathers several rows' papers in one card (`together`), false only one that does not; an entry without it names either, as before.

#### Scenario: Mijn Zuidwaard's invoices in two columns as board zuidwaard/PtInvoices
- **GIVEN** portal `mijn-zuidwaard` lays out shillinq's page `salesInvoices`: the documents block with `blockTogether: true` aside under "Betaalbewijzen", and a note "Vragen over een factuur?" aside
- **WHEN** Wilma Brands opens Facturen on a wide screen and chooses VF-2026-0318
- **THEN** the invoice list, the open invoice with its pay card and its own papers ("Documenten") stand in the main column
- **AND** "Betaalbewijzen" and "Vragen over een factuur?" stand in the side column
