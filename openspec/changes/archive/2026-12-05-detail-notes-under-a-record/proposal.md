# Proposal: detail-notes-under-a-record

## Why

Board zuidwaard/PtInvoices closes Wilma Brands' open invoice with "Liever zelf overmaken?": the amount, the account number, the name on the account and the invoice number to quote. A contributed collection had no way to say a sentence under one record that the record itself fills.

## What Changes

- A collection MAY declare `detailNotes` (heading, a text with `{field}` / `{field:render}` places, optional `where`); portaliq keeps them fail-closed.
- The site's detail card shows a note under the record when its condition holds and every place has a value; an account number reads in groups of four.
- shillinq declares the transfer note on salesInvoices from the invoice's payment account (EN 16931 BT-84 / BT-85), and the Zuidwaard set gives Wilma's open invoice that account (its own PR).

Not in this change: the iDEAL bank choice card, the intro sentence above the invoice, the project's amounts and the proofs of payment on the same board.
