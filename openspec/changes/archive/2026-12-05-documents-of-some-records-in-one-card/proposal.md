# Proposal: documents-of-some-records-in-one-card

## Why

Board zuidwaard/PtInvoices draws one card "Betaalbewijzen" in the right column: the papers of the paid invoices (the proof of payment and the invoice as a pdf of down payment 2026-0917), whichever invoice the detail card beside it shows. A documents block could already list one row's papers (`documents-follow-the-detail-row`) or every row's papers as a group per row (`eachRecord: true`), but not the papers of some rows gathered in one card. `documents-follow-the-detail-row` left this out on purpose ("Not in this change").

## What Changes

- A `documents` block with `eachRecord: true` MAY declare `together: true`: it draws one card that lists the papers of every row it reads, in the rows' order, each opened through its own row's per-object route.
- Such a block MAY declare `rowWhen: {field, in}` (the same shape as an endpoint row action's): it reads only the rows whose projected field holds one of the listed values. A malformed `rowWhen` or a field the collection does not project is left out, so the block reads every row as before.
- No row matching leaves the card out; one failed read shows the block's "could not be loaded" alert with "Try again".
- shillinq declares the card on salesInvoices (`rowWhen: {field: lifecycleState, in: [paid]}`, "Betaalbewijzen"), its own PR.

Not in this change: the two columns of the board (the portal's `blockLayout` places blocks; Mijn Zuidwaard declares none yet), and the board's line "pdf · 7 november · iDEAL" (the card shows the paper line every documents block shows).
