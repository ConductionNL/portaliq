# Tasks: invoice-lines-as-a-table

- [x] **T1**: `format: lines` with `columns`/`totals` kept fail-closed — PHPUnit `CollectionFieldConfigNormaliserTest::testALineFieldKeepsItsColumnsAndTotals`
- [x] **T2**: the detail card draws the lines as a table with its totals and leaves the field out of the facts — node `tests/line-table.spec.mjs`
- [x] **T3**: shillinq declares it on salesInvoices; live on Nextcloud 34 + PostgreSQL 16 with the zuidwaard set: Wilma's thermostat invoice reads as the board's lines table
