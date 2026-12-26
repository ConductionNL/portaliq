# Proposal: foot-total-said-once

## Why
On mijn-commonground's invoices page the table's foot line already writes "9 van 9 facturen · Totaal: € 12.060,00", and shillinq's salesInvoices collection adds its own sums under the rows ("Betaald tot nu toe", "Nog te betalen"). The board (commonground/PtInvoices) shows one total line. Two totals under one table read as a contradiction (gross against net).

## What changes
- A table whose layout entry has a foot line with a sum field draws the collection without its own `sums`: the foot's total stands for them. A foot with only a sentence keeps the sums.
- Generic: it follows the existing rule that a tabs counted line stands for the collection's lead.

## Impact
- `src/site/lib/tableFoot.js` (`withoutSumsTheFootSays`), `ContributionPage.vue` (`tableCollectionOf`).
- No portal-level field changes; mijn-commonground is the only site with a foot sum today.
