# Proposal: invoice-lines-as-a-table

## Why

Board zuidwaard/PtInvoices (design-system #1368) shows Wilma Brands' open invoice with its lines as a table (Omschrijving, Aantal, Prijs, Bedrag) and Subtotaal, Btw and Totaal under it. Mijn Zuidwaard's invoice detail card read `invoiceLines` as one run of raw parts ("1, Thermostaat extra zone slaapkamer, 1, C62, 152,89, 152,89, S, 21"), the generic way a nested list reads.

## What Changes

- A field config MAY declare `format: lines` with `columns` and `totals`; the normaliser keeps only well-formed entries (at most eight each, known render kinds, `emphasis` on a total only).
- The site's detail card draws such a field as a table with its totals under it, and leaves it out of the facts.
- shillinq declares it for salesInvoices' `invoiceLines`, projects `netAmount`, and leaves the net and VAT amounts to the totals (shillinq change in its own PR).

Not in this change: the rest of the PtInvoices board (the iDEAL bank choice card, the bank transfer text, the project's amounts and proofs of payment).
