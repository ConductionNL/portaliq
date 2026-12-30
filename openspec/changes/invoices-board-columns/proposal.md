# Invoices table: this year only, no folder column

## Why
Board conduction/PtInvoices shows the invoices of this year under "Facturen 2026" and has no Map column. The signed-in invoices page still lists every invoice ever sent, with a Map column that says "Facturen" on every row. Story ConductionNL/portaliq#5245, points 3 and 4.

## What changes
- A source of `nlOwnRecordList` may say `thisYear: true`. The table and its count then hold only the rows dated in the current calendar year.
- `nlOwnRecordList` gets a `hideFolder` prop (default off). On, the table has no Map column.
- The nl and en invoices pages of mijn-conduction use both, and their lede counts this year's invoices.

## Impact
Configuration and one generic widget. Every other placement keeps its folder column and all its rows, because both options default to the old behaviour.
