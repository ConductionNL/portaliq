# portal-contribution-contract (delta)

## ADDED Requirements

### Requirement: An each-record documents block may gather the papers of some records in one card

A `documents` block with `eachRecord: true` MAY declare `together: true`; any other value MUST be left out. Such a block MUST draw one card that lists the papers of every row it reads, in the rows' order, and MUST open each paper through the per-object route of its own row. The block MAY declare `rowWhen` as `{field, in}`; it MUST be kept only when `field` is a field the collection projects and `in` holds at least one scalar value (other values dropped), and the block then reads only the rows whose field holds one of those values. A block without `eachRecord: true` MUST keep neither key. When no row matches, the card MUST be left out; when any row's read fails, the card MUST say the documents could not be loaded and offer to try again.

#### Scenario: Wilma's proofs of payment beside her invoices
- GIVEN shillinq's page salesInvoices with a block `{type: documents, collection: salesInvoices, eachRecord: true, together: true, rowWhen: {field: lifecycleState, in: [paid]}, label: Betaalbewijzen}`
- AND Wilma has the open invoice 2026-0944 and the paid down payment 2026-0917
- WHEN she opens Facturen
- THEN one card "Betaalbewijzen" lists "Betaalbewijs aanbetaling" and the invoice pdf of 2026-0917, and nothing of 2026-0944
- AND opening the proof streams it through 2026-0917's own documents route
- @e2e exclude covered by PHPUnit `ListBlockNormaliserTest::testDocumentsOfSomeRecordsInOneCard`, node `tests/site-documents-together.spec.mjs`, and the live check in the pull request

#### Scenario: A malformed condition
- GIVEN the same block with `rowWhen: {field: secret, in: [paid]}` where the collection does not project `secret`
- WHEN the manifest is normalised
- THEN the block keeps `eachRecord` without `rowWhen`
- @e2e exclude normaliser output, covered by PHPUnit `ListBlockNormaliserTest::testDocumentsOfSomeRecordsInOneCard`
