## ADDED Requirements

### Requirement: A foot line may name the year of its rows

When a collection table's layout entry declares a `foot` with a well formed
`yearField`, the portal SHALL fill `{year}` in the foot's sentence and sum
label with the year of the newest value of that field among the rows the
table holds for its tab, search and filters. When no held row gives a year,
the sentence or sum label that asks for `{year}` SHALL be left out whole. A
foot without a `yearField` SHALL read as before.

#### Scenario: The invoices of a client
- **GIVEN** mijn-commonground lays its invoices table out with a foot "{count} van {all} facturen in {year}", sum label "Totaal {year}" and year field `invoiceDate`
- **AND** the client's newest invoice is dated in 2026
- **WHEN** a client opens the invoices page
- **THEN** under the table stands "7 van 10 facturen in 2026" and "Totaal 2026: € 12.920,00"

#### Scenario: Rows without a date
- **GIVEN** a foot whose sentence holds `{year}`
- **AND** no held row carries a date in its year field
- **WHEN** the table is drawn
- **THEN** the sentence is left out and the total stands without its label
