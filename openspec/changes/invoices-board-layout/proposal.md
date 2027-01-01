# Invoices page follows the PtInvoices board layout

## Why
The signed-in invoices page of mijn-conduction still carried the folder rail and search field of the other documents pages, with Betaalafspraken and "Klopt er iets niet?" in the left column. Board conduction/PtInvoices draws neither rail nor search: one table, and the payment terms and the question card on the right. The question card also lost its "Vraag stellen over een factuur" button, because a note without a tone draws only its heading and text.

## What changes
- The invoices pages (nl and en) drop the folder rail and the search field.
- The table and the yearly total take the left eight columns; Betaalafspraken and the question card stand on the right.
- The question note is a card, so its button shows.

Configuration only, in `lib/Settings/sites/mijn-conduction.json`; no widget changes.

## Story
ConductionNL/portaliq#5245
