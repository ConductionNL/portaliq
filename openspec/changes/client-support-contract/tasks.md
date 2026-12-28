# Tasks: client support and contract

- [ ] 0. pipelinq change for priority, target, paused clock, followers and "mark as solved" on `clientRequests` (design.md Q1). shillinq check of contract facts and UBL (Q2).
- [ ] 1. Ticket list with tabs, filters, export and the promise per row (REQ-CSP-001). Both client portals list pipelinq `organisationRequests` and `contracts`, scoped on the stamped `clientId`; tabs, export and the promise wait on task 0.
- [ ] 2. Ticket page: conversation, timeline, details, reply with a file, mark as solved (REQ-CSP-002).
- [x] 3. Clock as reported by pipelinq (REQ-CSP-003).
- [ ] 4. Service-level block for the month (REQ-CSP-004), after Q1.
- [ ] 5. Support hours and outage report from site configuration (REQ-CSP-005).
  - [x] 5a. Support hours and outage line shown on every signed-in page (portaliq#5151). Reporting an outage stays open (portaliq#5104, needs a ticket priority).
  - [x] 5b. A side-column note may carry a `preset`; Mijn Conduction's "Meld een storing" opens the new ticket with `requestType: storing` (portaliq#5104). That the request then gets P1 is pipelinq's part.
- [ ] 6. Contract block and contract documents with signing (REQ-CSP-006), after Q2 and Q3. Q3 is decided in design.md: the paper to sign is a filinq signing request; waits on ConductionNL/filinq#3303.
- [ ] 7. Invoices with PDF and UBL, yearly total and zip, cost per month with a table alternative, billing address (REQ-CSP-007).
  - [x] 7a. An open invoice draws its pay-by date in the warning tone: a source's `openStatuses` (Mijn Conduction: issued, overdue), node spec `tests/invoice-due-warning-tone.spec.mjs`.
  - [ ] 7b. PDF and UBL per invoice, the yearly zip and the cost per month chart.
- [x] 8. Document folders (REQ-CSP-008).
- [ ] 9. Support hour budget (REQ-CSP-009), after Q4.
  - [x] 9a. Q4 resolved: the bundle is shillinq's periodic hour `RetainerPool`, contributed as `mySupportHours` (design.md, ConductionNL/shillinq#4637). `nlOwnBalance` draws it as the board does: `display: used` gives "3 van 8 uur gebruikt", `lapseField` gives the day unused hours lapse (node tests in `tests/own-balance.spec.mjs`).
  - [ ] 9b. After shillinq#4637 merges: place the support-hours card (`collection: mySupportHours`, `valueField: hoursLeft`, `totalField: includedHours`, `lapseField: periodEnd`, `display: used`) on the Mijn Conduction overview with the link to Support plus, and the Playwright test of "Hours left this month".
- [x] 10. Contact people on the overview (REQ-CSP-010), after Q5.
- [ ] 11. Tests: PHPUnit for scoping and the folder grouping, Playwright per scenario; drop each `@e2e exclude` line as its test lands.
