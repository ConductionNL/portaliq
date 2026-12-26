## ADDED Requirements

### Requirement: A collection table block may draw a column of its own

A collection table block's `columns` MAY hold, next to field names that pick
the app's declared columns, an object `{field, label, labels?, render?,
itemField?}` for a field the rows carry. The portal SHALL draw it with the
heading in the page language (`labels[<lang>]`, else `label`), over the app's
column for that field when there is one and as a column of its own when there
is none. `render` SHALL be one of text, date, month, currency, badge or
number; `month` SHALL read a date as its month and year. With `itemField` a
list value SHALL read as that field of each item, joined with commas. Each
field SHALL be drawn once, at most twenty columns are kept, and an entry
without a plain field name SHALL be ignored. The CSV export SHALL read the
cells the same way.

#### Scenario: The invoices of a client by period

- **GIVEN** an invoices table block with columns `invoiceNumber`, `{field: invoiceDate, label: Periode, render: month}`, `{field: invoiceLines, label: Omschrijving, itemField: itemName}` and `{field: netAmount, label: Bedrag (zonder btw), render: currency}`
- **WHEN** an invoice of 8 December 2026 has the lines "420 licenties Gemeente" and "2 TB extra opslag" and a net amount of 1340
- **THEN** its row reads the number, "december 2026", "420 licenties Gemeente, 2 TB extra opslag" and "€ 1.340,00"

#### Scenario: A column the block cannot keep

- **GIVEN** a block column with field `bad name` or with render `script`
- **WHEN** the portal lays out the table
- **THEN** the column with the bad field is left out and the other is drawn as text
