# Tasks: documents-of-some-records-in-one-card

- [x] **T1**: the normaliser keeps `together: true` and a well-formed `rowWhen` on an each-record documents block: PHPUnit `ListBlockNormaliserTest::testDocumentsOfSomeRecordsInOneCard`
- [x] **T2**: the site draws one card with the papers of the rows `rowWhen` names, each opened through its own row (`DocumentsBlock.vue` `records`, `documents.js` `togetherRows` / `mergeRecordDocuments`): node `tests/site-documents-together.spec.mjs`
- [x] **T3**: shillinq declares "Betaalbewijzen" on salesInvoices (shillinq `PAID_INVOICE_PAPERS`); live on Nextcloud 34.0.6 + PostgreSQL 16 (OpenRegister main, zuidwaard set) as Wilma at 1440 px, nl and en: one card "Betaalbewijzen" / "Proofs of payment" with the proof and the invoice pdf of the paid VF-2026-0288 only, one documents read for that row, the proof downloads; with VF-2026-0318 open its own "Documenten" card stands above it; 0 page errors
