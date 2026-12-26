## ADDED Requirements

### Requirement: A foot line with a total stands for the collection's own sums

When a collection table's layout entry declares a `foot` with a well formed
`sumField`, the portal SHALL draw that table without the collection's own
`sums`, so the table says its total once. A foot without a sum field SHALL
leave the collection's sums as they are. The collection's other keys (its
lead, columns and empty text) SHALL stay.

#### Scenario: The invoices of a client
- **GIVEN** shillinq's salesInvoices declares sums "Betaald tot nu toe" and "Nog te betalen"
- **AND** mijn-commonground lays its invoices table out with a foot summing `netAmount` as "Totaal"
- **WHEN** a client opens the invoices page
- **THEN** under the table stands only the foot line "9 van 9 facturen · Totaal: € 12.060,00"
- **AND** the lead "Eén factuur staat open" still stands over the table

#### Scenario: A foot that only counts
- **GIVEN** a table whose foot has a sentence and no sum field
- **WHEN** the table is drawn
- **THEN** the collection's own sums stand under its rows as before
