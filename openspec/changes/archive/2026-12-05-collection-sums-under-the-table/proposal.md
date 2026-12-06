# Proposal: collection-sums-under-the-table

## Why

Board zuidwaard/PtInvoices closes Wilma Brands' list of invoices with what she has paid so far and what is still to pay. A contributed collection's table had no way to say a total under its rows.

## What Changes

- A collection MAY declare `sums` (label, amount field, optional `where` on a field and its values); portaliq keeps them fail-closed.
- The site's collection table shows them under its rows, in euros, over the rows it shows.
- shillinq declares "Paid so far" and "Still to pay" on salesInvoices (its own PR).

Not in this change: the board's "open en nog te komen" part of the second sum, which counts the final invoice before it exists (project data, not an invoice).
