## MODIFIED Requirements

### Requirement: A portal may lay out the blocks an app contributes

An entry on a `detail` block MAY give `opensRow` (`field` and a list `in`): until the resident picks a row, the detail, and every block that follows the row it shows, SHALL show the first row of the collection whose field holds one of those values, and the list SHALL mark that row as picked; a page without one waits for a pick, as before.

#### Scenario: Mijn Zuidwaard's invoices open on the open invoice
- **GIVEN** portal `mijn-zuidwaard` gives shillinq's detail block on `salesInvoices` `opensRow` with `lifecycleState` in `overdue`, `issued` and `disputed`
- **WHEN** Wilma Brands opens Facturen
- **THEN** without a click the page shows VF-2026-0318 with "Betaal € 185,00 met iDEAL" and its own papers, the row marked in the list
- **AND** when she picks VF-2026-0288 the page shows the paid invoice, without a pay card
