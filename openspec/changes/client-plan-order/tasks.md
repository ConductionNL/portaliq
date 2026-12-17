# Tasks: client plan order

- [x] 0. Decide design.md Q1 (package catalogue owner) and Q3 (a prospect's request). Nothing that shows a price starts before Q1. Decided 17 Dec 2026, see design.md.
- [ ] 1. Calculator block reading the catalogue, monthly or yearly, with honest absence (REQ-CPO-001). Started: `PlanQuote` (lines, monthly sum, price per user, no quote for an unknown package or option) is built and unit tested; the block `nlPlanCalculator` (package, users, options in; lines, monthly sum, price per user out; honest absence) is built and unit tested, reading the catalogue rows `{kind, id, label, cents}` of the source app's public index. The yearly term (Q5, decided 17 Dec) is built and tested in both: a `yearlyCents` cell per row, a term switch shown only when the catalogue has yearly prices, and 'no yearly price for this choice' when a chosen line has none. Open: shillinq publishing the `plans` kind.
- [ ] 2. Three-step environment request as a portal form with a summary aside and drafts (REQ-CPO-002). Interim on feat/client-portal-pages: mijn-commonground /bestellen and mijn-conduction /aanvragen write the request as a pipelinq ticket through `createRequest` (category Sales, no price), with the question block's new `wording`, `preset` and `initial` props. There is no platform order API.
- [ ] 3. Order page on the current shillinq subscription, writing a ticket (category order) with the lines, monthly sum, start, purchase number and approvals (REQ-CPO-003). Q4 decided 17 Dec: no shillinq sales order from the portal yet; staff create it from the ticket.
- [ ] 4. Approval limit per organisation as configuration, waiting orders, approval by a second administrator (REQ-CPO-004). Started: `OrderApprovalRule` (decide over cents, approvers, mayApprove; no limit set places alone) is built and unit tested; configuration, waiting-order storage and the page are open.
- [ ] 5. Agreeing in a ticket places the waiting order (REQ-CPO-005).
- [ ] 6. Quote request from the three places (REQ-CPO-006).
- [ ] 7. App request form with installed apps disabled (REQ-CPO-007).
- [ ] 8. "Pakket wijzigen" link to the order page (REQ-CPO-008).
- [ ] 9. Tests: PHPUnit for the sum, the proration and the approval rule, Playwright per scenario; drop each `@e2e exclude` line as its test lands.
