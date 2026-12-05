## ADDED Requirements

### Requirement: A details section may lead the details page

A page with `detailsSection: true` MAY declare `detailsLead: true`. The page resolver MUST keep it only when it is `true` and the page is a details section. The site MUST draw the blocks of such a page right above the details page's heading, as a small muted line (the board's eyebrow), in contribution order; the other details sections stay after the registered details.

#### Scenario: Wilma's customer line opens Mijn gegevens
- GIVEN shillinq's `customerLineOnDetails` page declares `detailsSection: true` and `detailsLead: true` with a text block "Customer since {customerSince} · customer number {customerNumber}"
- WHEN Wilma Brands opens Mijn gegevens in Mijn Zuidwaard
- THEN she reads "Klant sinds juni 2024 · klantnummer K-2024-0388" as a muted line right above the heading, as board zuidwaard/PtAccount
- @e2e exclude pinned by `tests/details-sections.spec.mjs` and `PageMenuKeysTest::testADetailsLeadIsKeptOnlyWhenTrueOnADetailsSection`; checked live on Nextcloud 34 + PostgreSQL 16

### Requirement: A text block may write a date as its month and year

A text block filled from the record MAY declare `months`, a list of field names. The normaliser MUST keep only names. The site MUST write a date in such a field as its month and year in the page's language ("juni 2024", "June 2024"); other dates keep their day.

#### Scenario: Customer since June 2024
- GIVEN a template "Klant sinds {customerSince}" with `months: ["customerSince"]` and a record whose `customerSince` is 2024-06-12
- WHEN the page is read in Dutch
- THEN it reads "Klant sinds juni 2024"
- @e2e exclude pinned by `tests/details-sections.spec.mjs` and `RecordBlockRichTextTest::testATemplateKeepsItsMonths`
