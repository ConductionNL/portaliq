## MODIFIED Requirements

### Requirement: Each folder counts its documents (REQ-CDO-007)

A link in the 'Mappen' card MAY name the collections it counts (`count`: one `{app, collection}` or
a list). Signed in, the link MUST show the number of rows those collections hold for the visitor,
summed, as a pill at the end of the row. The 'Alles' link MUST count every source the 'Alle
documenten' table lists, so its number equals the count line of the table. While a collection is not
read, failed or is not offered, the link MUST show no number rather than a number that is too low.
Board: conduction/PtDocuments.

#### Scenario: Alles counts the signing requests
@e2e exclude render check in the conduction demo first; tests/documents-all-count.spec.mjs covers the counted sources
- GIVEN Fatima's organisation has contracts, a contract waiting for a signature and invoices
- WHEN she opens Documenten
- THEN 'Alles' shows the same number as the count line of 'Alle documenten'
