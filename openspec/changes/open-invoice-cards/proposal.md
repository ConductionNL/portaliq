# Proposal: open-invoice-cards

## Why

Board conduction/PtDocuments draws Facturen on the documents page as one white card per open
invoice: its number, its state, the amount, what it is for, the pay-by date and the PDF and UBL
files. Today the page shows the three newest invoices as a table, paid ones included, so the
invoice the client still has to pay does not stand out (portaliq#5264).

## What changes

- The own-record list (`nlOwnRecordList`) gets a `display` prop. `table` stays the default;
  `open-cards` shows one card per row whose status a source names in `openStatuses`, newest
  first, within the limit.
- A source may name a `ubl` field beside `download`; both are kept only as an https address or a
  path on the site, as the existing actions are (REQ-CDO-011). The table's actions column shows
  UBL too.
- The documents page of `mijn-conduction` (Dutch and English) shows its Facturen block as open
  cards, with the pay-by date, the invoice note and the open states `issued` and `overdue`.

## Out of scope

- Which shillinq fields hold an invoice's PDF and UBL address: the documents page names them once
  shillinq exposes them; until then the cards show no file links.
