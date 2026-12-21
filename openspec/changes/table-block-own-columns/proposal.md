# Table block own columns

## Why

Board commonground/PtInvoices draws the invoices table with the columns
Factuur, Periode, Omschrijving, Bedrag (zonder btw) and Status. The table
block could only pick and order the columns the app declared (shillinq
declares Invoice, Date, Due date, Amount incl. VAT and Status), so the period,
the description and the amount without VAT could not be drawn, although the
rows carry `invoiceDate`, `invoiceLines` and `netAmount`.

## What changes

- A collection table block's `columns` MAY hold, next to field names, an
  object `{field, label, labels?, render?, itemField?}`: a column of the
  block's own for a field the rows carry. Its heading is `labels[<lang>]`,
  else `label`; over a column the app declared for that field it replaces the
  heading and render, otherwise it stands alone.
- `render` is one of text, date, month, currency, badge, number. The new
  `month` reads a date as its month and year ("december 2026").
- `itemField` reads a list value as that field of each item, joined with
  commas ("420 licenties Gemeente, 2 TB extra opslag" from an invoice's
  lines). The CSV export reads cells the same way.
- `PortalBlockLayoutColumns` keeps `columns` in a fixed shape (each field
  once, at most twenty); the register schema documents it.
- mijn-commonground draws its invoices as on the board, and its foot adds up
  `netAmount`, the amount the column shows.

## Not in this change

The board's "pdf · UBL" cell (links to the invoice's papers), the tabs
(Facturen, Contract en afspraken, Verbruik per maand), the cost chart and the
Documenten card are later pieces.
