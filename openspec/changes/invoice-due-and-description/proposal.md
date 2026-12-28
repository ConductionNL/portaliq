# Invoices table: pay-by date and description

## Why

Board conduction/PtInvoices lists each invoice with the columns Factuur, Datum, Betalen voor, Omschrijving,
Bedrag and Status. The own-record list could show a date, an amount and a status, but had no way to show
by when an invoice is to be paid or what it is for, so the invoices page on mijn-conduction left both out
(portaliq#5245).

## What changes

- A source of the own-record list may name `due`, the field holding the date a row is to be paid by. The
  row writes it as a date in the page language under "Betalen voor" / "Pay by".
- A source may name `description`, the field holding a short text about the row. The row shows it under
  "Omschrijving" / "Description", and the table's search finds a row by it.
- The table draws each of these columns only when at least one row has a value, as it does for the amount
  and the size.
- mijn-conduction's invoices pages (Dutch and English) name `dueDate` and `invoiceNote` of shillinq's
  salesInvoices, which shillinq's client contribution already exposes (shillinq#4397).

## Not in this change

The computed lead ("Eén factuur open, betaal voor 5 januari"), the payment term line and the yearly total
of the board stay as the next tasks of portaliq#5245, as does the render at 1440 and 390 px.
