# Tasks: client plan order

- [ ] 0. Decide design.md Q1 (package catalogue owner) and Q3 (a prospect's request). Nothing that shows a price starts before Q1.
- [x] 1. Calculator block reading the catalogue, monthly or yearly, with honest absence (REQ-CPO-001). Block `nlPlanCalculator`, on /pakketten of mijn-commonground; `PublicIndexItems` passes cents, yearlyCents, unit and features.
- [x] 2. Three-step environment request as a portal form with a summary aside and drafts (REQ-CPO-002). Interim on feat/client-portal-pages: mijn-commonground /bestellen and mijn-conduction /aanvragen write the request as a pipelinq ticket through `createRequest` (category Sales, no price), with the question block's new `wording`, `preset` and `initial` props. There is no platform order API.
- [ ] 3. Order page on the current shillinq subscription, writing a shillinq sales order and a ticket (REQ-CPO-003), after Q4.
- [ ] 4. Approval limit per organisation as configuration, waiting orders, approval by a second administrator (REQ-CPO-004). Started: `OrderApprovalRule` (decide over cents, approvers, mayApprove; no limit set places alone) is built and unit tested; configuration, waiting-order storage and the page are open.
- [ ] 5. Agreeing in a ticket places the waiting order (REQ-CPO-005).
- [ ] 6. Quote request from the three places (REQ-CPO-006).
- [ ] 7. App request form with installed apps disabled (REQ-CPO-007). Started: the contact form takes `installed` (`{app, collection, field, option}`) and disables the options the client already has, unit tested (`installed-options.spec.mjs`). Open: the three-step request form as site configuration (users, start month, linked apps, the consultant named), which needs the pipelinq action to declare those fields and a source for the installed apps on the environment row.
- [ ] 8. "Pakket wijzigen" link to the order page (REQ-CPO-008).
- [ ] 9. Tests: PHPUnit for the sum, the proration and the approval rule, Playwright per scenario; drop each `@e2e exclude` line as its test lands.
