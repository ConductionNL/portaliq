## ADDED Requirements

### Requirement: A table column of amounts stands right

A collection table SHALL draw a column whose render is `currency` aligned to
the end of the cell, its heading included, in figures of one width, so the
amounts line up. Other columns SHALL keep their alignment. Where the table
reads its rows as label-and-value lines (a narrow table), the amount SHALL
stand at the start after its label.

#### Scenario: The invoices of a client
- **GIVEN** an invoices table with a column "Bedrag (zonder btw)" rendered as currency
- **WHEN** a client opens the invoices page on a wide screen
- **THEN** the amounts and their heading stand right in the column, lined up
- **AND** the invoice number and status columns stand at the start

#### Scenario: A phone
- **GIVEN** the same table on a 390 pixel wide screen
- **WHEN** the rows read as label-and-value lines
- **THEN** "Bedrag (zonder btw)" is followed by "€ 1.340,00" at the start of the value column
