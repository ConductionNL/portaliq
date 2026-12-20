# Table foot line

## Why

Board commonground/PtInvoices writes a line under the invoices table: on the
left how many invoices the table shows ("7 van 10 facturen in 2026"), on the
right their total ("Totaal 2026: € 12.920,00"). A collection table had no
place for such a line, so mijn-commonground's invoices page ended at the last
row.

## What changes

- A collection table (`blockLayout[]` of type `collection`) MAY carry `foot`:
  `sentence` (per language in `sentences`) with `{count}` for the rows the
  table shows (after its limit) and `{all}` for the rows its tab, search and
  filters hold, and `sumField`, a field of the rows whose values add up to an amount
  in euros, after `sumLabel` (per language in `sumLabels`).
- The site writes the line under the table: the sentence on the left, the
  total of the held rows on the right. A total without one held row carrying a number is left
  out, never written as € 0,00.
- `PortalBlockLayoutFoot` keeps `foot` in a fixed shape; the register schema
  documents it.
- mijn-commonground lays out its shillinq `salesInvoices` table with a foot
  over `grossAmount` (nl + en).

## Not in this change

The year in the board's line ("in 2026", "Totaal 2026") needs a year filter
over the invoices, and "alles downloaden (zip)" needs a download of every
invoice pdf; both are later pieces.
