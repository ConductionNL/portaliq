# Proposal: collection-lead-above-the-table

## Why

Board zuidwaard/PtInvoices opens Wilma Brands' Facturen with one sentence about what is open: "Eén factuur staat open: € 185 voor de thermostaat in de slaapkamer, te betalen voor 12 december." A contributed collection's table had no way to say anything above its rows.

## What Changes

- A collection MAY declare `lead`: a `one` text filled from the single row that matches its optional `where` (places as in `detailNotes`), and a `many` text whose only place is `{count}`; portaliq keeps it fail-closed.
- The site's collection table shows the sentence above its rows: `one` when exactly one row it shows matches, `many` when more do, nothing when none does.
- shillinq declares the lead on salesInvoices over the open invoices (its own PR).

Not in this change: the board's "voor de thermostaat in de slaapkamer" (an invoice carries no short description, only its line's item name) and its second sentence about the final invoice that follows after delivery (project data, not an invoice).
