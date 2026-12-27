# Tasks: client support and contract

- [ ] 0. pipelinq change for priority, target, paused clock, followers and "mark as solved" on `clientRequests` (design.md Q1). shillinq check of contract facts and UBL (Q2).
- [ ] 1. Ticket list with tabs, filters, export and the promise per row (REQ-CSP-001). Both client portals list pipelinq `organisationRequests` and `contracts`, scoped on the stamped `clientId`; tabs, export and the promise wait on task 0.
- [ ] 2. Ticket page: conversation, timeline, details, reply with a file, mark as solved (REQ-CSP-002).
- [ ] 3. Clock as reported by pipelinq (REQ-CSP-003).
- [ ] 4. Service-level block for the month (REQ-CSP-004), after Q1.
- [ ] 5. Support hours and outage report from site configuration (REQ-CSP-005).
  - [x] 5a. Support hours and outage line shown on every signed-in page (portaliq#5151). Reporting an outage stays open (portaliq#5104, needs a ticket priority).
  - [x] 5b. A side-column note may carry a `preset`; Mijn Conduction's "Meld een storing" opens the new ticket with `requestType: storing` (portaliq#5104). That the request then gets P1 is pipelinq's part.
- [ ] 6. Contract block and contract documents with signing (REQ-CSP-006), after Q2 and Q3.
- [ ] 7. Invoices with PDF and UBL, yearly total and zip, cost per month with a table alternative, billing address (REQ-CSP-007).
  - [x] 7a. The zip of a year's papers: `GET /portal/api/collections/{register}/{schema}/documents-year/{year}` packs the files of the subject's own rows of that year, for a collection whose `documents` declares `year: {dateField, mimeType?}` (pdf by default). A collection whose papers need an `opened` or `terms` check is never bundled.
  - [x] 7b. The download button under a table: a foot's `download` words (per language in `downloads`) with `{year}` offer the year's zip; Mijn Commonground's invoices page uses it.
  - [ ] 7c. shillinq's `salesInvoices` declaring `documents.year` (ConductionNL/shillinq#4592, PR shillinq#4593), then a Playwright test of the download.
- [ ] 8. Document folders (REQ-CSP-008).
- [ ] 9. Support hour budget (REQ-CSP-009), after Q4.
- [ ] 10. Contact people on the overview (REQ-CSP-010), after Q5.
- [ ] 11. Tests: PHPUnit for scoping and the folder grouping, Playwright per scenario; drop each `@e2e exclude` line as its test lands.
