## ADDED Requirements

### Requirement: A detail field may read as a table of lines with totals

A collection's `fieldConfigs.<field>` MAY declare `format: lines` with `columns`, a list of `{field, label?, render?}` naming the parts of each line, and `totals`, a list of `{field, label?, render?, emphasis?}` naming fields of the record itself. `render` is one of `text`, `number`, `currency` or `date`. The normaliser MUST keep at most eight columns and eight totals, each with a field name, a string label of at most 200 characters and a known render, and `emphasis` only on a total; it MUST drop a malformed entry, and MUST drop the `lines` format when no column is left. On the detail card the site MUST draw such a field as a table, one row per line in the declared columns, with the totals that have a value under it (an emphasised total drawn as the closing total), and MUST NOT list the field among the facts.

#### Scenario: An invoice's lines read as a table with subtotal, VAT and total
- GIVEN shillinq's salesInvoices declares `fieldConfigs.invoiceLines: {format: lines, columns: [itemName, quantity, netPrice, netAmount], totals: [netAmount, vatAmount, grossAmount (emphasis)]}`
- WHEN Wilma Brands opens her open invoice for the thermostat in Mijn Zuidwaard
- THEN the card shows Omschrijving, Aantal, Prijs and Bedrag over the thermostat line, then Subtotaal € 152,89, BTW € 32,11 and Totaal € 185,00, as on board zuidwaard/PtInvoices
- AND the lines no longer read as one run of their raw parts among the facts
- @e2e exclude pinned by `tests/line-table.spec.mjs` and `CollectionFieldConfigNormaliserTest::testALineFieldKeepsItsColumnsAndTotals`; checked live on Nextcloud 34 + PostgreSQL 16

