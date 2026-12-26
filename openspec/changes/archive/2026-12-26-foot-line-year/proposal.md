# Proposal: foot-line-year

## Why
The board commonground/PtInvoices writes under the invoices "7 van 10 facturen in 2026" and "Totaal 2026: € 12.920,00". The foot line on mijn-commonground reads "9 van 9 facturen" and "Totaal: ...": the year is missing, so the total does not say which period it covers.

## What changes
- A collection table's `foot` may name a `yearField`, a date field of its rows. `{year}` in the foot's sentence and sum label then reads the year of the newest value of that field among the held rows.
- Words that ask for a year no row gives are left out whole (the sentence, or the sum label before the total), never shown as "facturen in".
- mijn-commonground's invoices foot names `invoiceDate` and words "{count} van {all} facturen in {year}" and "Totaal {year}".

## Impact
- `src/site/lib/blockLayout.js` (`footIn`), `src/site/lib/tableFoot.js` (`footLine`), `lib/Service/Cms/PortalBlockLayoutFoot.php`, the register schema (`foot.yearField`).
- Portal-level field on an installed portal: mijn-commonground `blockLayout` (the salesInvoices entry's `foot`).
