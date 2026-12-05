# Proposal: documents-follow-the-detail-row

## Why

Board zuidwaard/PtInvoices shows the papers of an invoice with the invoice: "Factuur als pdf" under the open invoice, and the proof of payment of the paid down payment ("Betaalbewijzen"). A collection could already name a documents provider, but its `documents` block stayed only on the collection's record page. The invoices page is a list with a detail card beside it, not a record page, and turning it into one would change a page that already follows the board (a record head and a "Back to" button over the lead and the sums).

## What Changes

- A `documents` block MAY stand on a page with a `detail` block of the same collection. It lists the documents of the row that detail shows, through the per-object route, and shows nothing while no row is open.
- On a record page nothing changes: the block reads the open record.
- shillinq declares an invoice documents provider on salesInvoices and the block on its page (its own PR).

Not in this change: one card that gathers the proofs of every invoice beside the list (the board's right column). An each-record documents block does that with a group per invoice, which is not what the board draws.
