# Proposal: invoice-cards-any-state

## Why

Board conduction/PtDocuments draws Facturen on the documents page as one white card per recent
invoice, paid ones included: 2026-118 Open, 2026-107 Betaald and 2026-099 Betaald, each with its
PDF and UBL. REQ-CDO-004 says the same: the three latest invoices, each with its amount and status.
The open-invoice-cards change read the board as "open invoices only", so a client whose invoices
are all paid sees "Je hebt geen openstaande facturen" and no card (portaliq#5264, compared on
1 January 2027).

## What changes

- The own-record list (`nlOwnRecordList`) gets a third `display` value, `cards`: one card per row
  whatever its status, newest first, within the limit. `open-cards` and `table` are unchanged.
- The documents pages of `mijn-conduction` (Dutch and English) show Facturen as `cards`, and their
  empty sentence says there are no invoices yet.
- The "Alle documenten" tables of those pages no longer name an amount field, so they draw the
  board's columns (Document, Map, Datum, Grootte, Status, Acties) without a Bedrag column. The
  Facturen folder page keeps its amounts.

## Out of scope

- The file-type badge and sub-line in the document cell that the board also draws.
