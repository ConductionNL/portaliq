# Proposal: collection-table-in-a-narrow-box

## Why

Board zuidwaard/PtInvoices lists "Al je facturen" in the side column. A collection's table placed there (281px at 1440) or shown on a phone (358px) kept its columns and scrolled sideways: the amount, status and actions sat out of view. detail-opens-on-a-row left the list in the main column for that reason.

## What Changes

- `CollectionTable` names its table roles and gives every cell after the first its column label (`data-label`). Below 30rem of its own box (a CSS container query, not a media query) each row reads as a block: the name on top, one "label value" line per column, then its actions; the column heads stay for a screen reader.
- Mijn Zuidwaard puts the invoice list aside again as "Al je facturen" ("All your invoices").

## Not in this change

- The board's compact two-sided row (title and meta left, amount and status right) and "klus ZI-2026-0917" under the heading.
