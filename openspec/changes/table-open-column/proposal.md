# Table open column

## Why

Board commonground/PtInvoices ends every invoice row with "pdf · UBL": a
link to the invoice's papers. An invoice row carries no address for its pdf
or its UBL file; the papers are on the invoice's detail (its documents card,
from shillinq's `invoiceDocuments`). The table had no way to draw one fixed
word per row that opens the row, so the column stayed empty.

## What changes

- A collection table block's own column MAY have `render: "open"` with a
  `word` (per language in `words`, at most 40 characters). Every row draws
  that word as a button that opens the row, like the row's first cell. The
  column's heading is for screen readers only, and each button's name says
  which row it opens ("pdf · UBL, F-2026-0412").
- Without a word the column reads as text. A table that cannot select rows
  draws no button.
- The CSV export leaves an open column out: it is a control, not data.
- `PortalBlockLayoutColumns` keeps `word` and `words`; the register schema
  documents them.
- mijn-commonground ends its invoices table with "pdf · UBL" (heading
  Documenten, screen readers only).

## Portal-level fields on an installed portal

`portal.blockLayout` (the salesInvoices table's `columns`). A site reload
applies it since portaliq 0.3.0-beta.19.

## Not in this change

A cell with two separate download links (pdf, UBL) needs an address per
paper on the row; shillinq lists the papers only per invoice. The tabs, the
cost chart and the Documenten card stay later pieces.
