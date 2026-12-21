# Proposal: table-amounts-right

## Why
The board commonground/PtInvoices puts the "Bedrag (zonder btw)" column right, so the amounts line up under each other and under the foot total. The site table put every column at the start, so € 1.340,00 and € 2.460,00 did not line up.

## What changes
- A collection table column with `render: currency` stands right, heading included, in figures of one width (Utrecht's `--numeric-column` and `--numeric-data` modifiers).
- On a narrow table, where each row reads as label-and-value lines, the amount stands at the start after its label as before.

## Impact
- `src/site/components/collections/CollectionTable.vue` (`isAmount`, classes, styles). Every portal's currency columns; no configuration.
