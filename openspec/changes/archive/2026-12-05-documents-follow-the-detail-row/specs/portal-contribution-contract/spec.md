## ADDED Requirements

### Requirement: A documents block may follow the row a detail block shows

A `documents` block MUST also stay on a page that holds a `detail` block of the same collection, when that page is not the collection's record page. It MUST list the documents of the row the detail block shows, through the per-object route, and MUST show nothing while no row is open. On a record page the block MUST keep reading the open record. A documents block beside a detail block of another collection MUST still be dropped.

#### Scenario: Wilma opens her paid down payment
- GIVEN shillinq's page salesInvoices with the blocks collection, detail and documents on salesInvoices, and no record collection
- WHEN the manifest is normalised
- THEN the documents block stays
- AND a documents block on another collection on the same page is dropped
- @e2e exclude normaliser output, covered by PHPUnit `ListBlockNormaliserTest::testADocumentsBlockFollowsADetailOfItsCollection`
