## 1. Layout
- [x] 1.1 Lay out keepiq's rotateCredential action on the access details page.
- [x] 1.2 Test the layout against what keepiq declares.
- [x] 1.3 The page head carries "Vraag rotatie aan" on the same action.
- [x] 1.4 The twin portal mijn-commonground lays out the same form and head button, with the board's line under each reason (ConductionNL/portaliq#5382).

## 2. Still open (story 5234)
- [x] 2.1 "Wat er daarna gebeurt" as a note of the form's step (a step note with lines), not a notes aside.
- [ ] 2.2 The contacts to notify, as a `recipients` block of the form step (spec: "A form step may list who will be told about the request").
  - [x] 2.2.1 `actionForm.js` reads a step's `recipients` block (title, role, line, translations) like its `note`, with tests.
  - [ ] 2.2.2 A read of the signed-in organisation's approved contacts holding a role, built on `PortalContactService::approvedContacts`, signed-in user first, with a unit test (a withdrawn contact is left out).
  - [ ] 2.2.3 `ActionBlock.vue` draws the card that cannot be edited, including the "nobody else" case.
  - [ ] 2.2.4 Both mijn portals declare "Wie krijgt bericht" / "Who will be told" with the role `beheer` on the rotation step.
  - [ ] 2.2.5 The e2e test `tests/e2e/mijn-conduction-rotation-recipients.spec.ts`.
- [ ] 2.3 The 1440 and 390 comparison with the board.
