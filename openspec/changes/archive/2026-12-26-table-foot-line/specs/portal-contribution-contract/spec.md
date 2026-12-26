## ADDED Requirements

### Requirement: A collection table may write a foot line under its rows

A collection table MAY declare `foot` with `sentence` (per language in
`sentences`), in which `{count}` stands for the rows the table shows after its
limit and `{all}` for the rows its tab, search and filters hold, and with
`sumField`, a field of the rows, and `sumLabel` (per language in
`sumLabels`). The portal SHALL write under the table one line: the sentence on
the left and, when a sum field is declared and at least one held row carries a
number in it, the label and the total of that field over the held rows as an
amount in euros on the right. Without such a row the portal SHALL leave the
total out rather than write a zero. A foot without a sentence and without a
well formed sum field SHALL be ignored.

#### Scenario: The invoices of a client

- **GIVEN** an invoices table with foot sentence `{count} van {all} facturen`, sum field `grossAmount` and sum label `Totaal`
- **WHEN** the table holds four invoices of € 1.000,10, € 920,20, € 11.000,00 and € 5,00 and shows the first three
- **THEN** the line under the table reads "3 van 4 facturen" on the left and "Totaal: € 12.925,30" on the right

#### Scenario: No amount to add up

- **GIVEN** the same foot
- **WHEN** no held invoice carries a gross amount
- **THEN** the line reads only "3 van 4 facturen", without a total
