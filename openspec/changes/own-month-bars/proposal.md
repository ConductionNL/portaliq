# A Mijn omgeving block may draw the sum of a field per month as bars

## Why
Board commonground/PtInvoices shows "Verbruik en kosten per maand": twelve bars, January to December, each the invoiced amount without VAT for that month, with the amount under the bar. The portal had no block that sums a visitor's own rows per month, so the page lacked the chart. The data is already there: the client's own `salesInvoices` rows carry `invoiceDate` and `netAmount`.

## What changes
- New generic site widget `nlOwnMonthBars` (Mijn omgeving group, signed in only): reads one collection of the visitor's own rows, sums `sumField` per month of `dateField` for the year of the newest row, and draws twelve bars with the month and the amount as list text.
- mijn-commonground places it as a foot note "Verbruik en kosten per maand" under the invoices table.

No register or schema change. No portal-level field: the note is part of the site's `blockNotes`, applied by a site reload.
