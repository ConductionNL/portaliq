## ADDED Requirements

### Requirement: A collection table in a narrow box reads one row as a block

The site SHALL draw a collection's table as a table while its own box is at least 30rem wide. In a
narrower box (a phone, a side column the portal places it in) it SHALL draw each row as a block: the
row's first value (its name, the button that picks it) on top, then one line per further column
with the column's label before the value, then the row's actions; the column heads SHALL stay for a
screen reader, and the table, its rows, heads and cells SHALL keep their table roles. The width is
the box's own, not the screen's, so the same list draws as a table in the main column and as blocks
in the side column of one page.

#### Scenario: Mijn Zuidwaard's invoices in the side column
- **GIVEN** portal `mijn-zuidwaard` places shillinq's `salesInvoices` list aside under "Al je facturen"
- **WHEN** Wilma Brands opens Facturen on a wide screen
- **THEN** the side column lists VF-2026-0318 over "Datum 1-12-2026", "Vervaldatum 15-12-2026", "Bedrag € 185,00", "Status Open" and its "Nu betalen", then VF-2026-0288, then "Betaald tot nu toe" and "Nog te betalen", as board zuidwaard/PtInvoices' Al je facturen
- **AND** on a phone the same list reads that way under the invoice
