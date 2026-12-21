# Proposal: table-badge-fill

## Why
Board commonground/PtInvoices draws an invoice's status as a filled pill ("Betaald" green on pale green). A table badge could draw a coloured mark and an outlined pill from tokens, not a fill.

## What changes
- A badge cell reads two more tokens per value: `--nldesign-website-table-badge-<value>-background` and `-<value>-text-color`. Unset, the badge looks as before (transparent, current colour).
- mijn-commonground: the invoices Status column renders as a badge; tokens for paid, issued (open) and overdue, pill radius and padding.

## Impact
- `CollectionTable.vue` (`badgeLook`, badge style). Portal-level field on an installed portal: `tokens` and `blockLayout` of mijn-commonground.
