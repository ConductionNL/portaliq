## MODIFIED Requirements

### Requirement: A list row opens its collection's record page

Unchanged wording; the site now follows it: a `detail` block on the collection is no list block, so a record page that draws its record with one is still the record page.

#### Scenario: A quote's record page draws its facts with a detail block and still opens from the list
- GIVEN pipelinq's `quote` page is the record page of `myQuotes`, with a `detail` block on `myQuotes` and the quote's lines
- AND the page `quotes` lists `myQuotes`
- WHEN Ahmed Benali chooses OFF-2026-0141 in the list
- THEN `quote` opens on that quote's route, its name the page heading once, its facts, its lines and the accept form (board zuidwaard/PtQuoteAccept)
- @e2e exclude covered by `node --test tests/open-record.spec.mjs` ("a record page that draws its record with a detail block is still the record page") and `tests/record-head.spec.mjs`; checked live on Nextcloud 34 + PostgreSQL 16
