## 1. Layout
- [x] 1.1 Lay out keepiq's rotateCredential action on the access details page.
- [x] 1.2 Test the layout against what keepiq declares.
- [x] 1.3 The page head carries "Vraag rotatie aan" on the same action.
- [x] 1.4 The twin portal mijn-commonground lays out the same form and head button, with the board's line under each reason (ConductionNL/portaliq#5382).

## 2. Still open (story 5234)
- [x] 2.1 "Wat er daarna gebeurt" as a note of the form's step (a step note with lines), not a notes aside.
- [ ] 2.2 The contacts to notify, as a `recipients` block of the form step (spec: "A form step may list who will be told about the request").
  - [x] 2.2.1 `actionForm.js` reads a step's `recipients` block (title, role, line, translations; `field` added in 2.2.3) like its `note`, with tests.
  - [ ] 2.2.2 keepiq: `rotateCredential` acts on a handover whose `recipients` field (already read by the "Wie mag bekijken" aside) carries the contacts with the role `beheer`. Check that the field lists only current contacts, with a keepiq unit test, and open a keepiq story if it does not.
  - [ ] 2.2.3 (the step flow in `forms/steps.js` carries the block: done) `SchemaForm.vue` draws the card that cannot be edited from the record's `field` (default `recipients`), with the signed-in user first and the "nobody else" case.
  - [ ] 2.2.4 Both mijn portals declare "Wie krijgt bericht" / "Who will be told" with the role `beheer` on the rotation step.
  - [ ] 2.2.5 The e2e test `tests/e2e/mijn-conduction-rotation-recipients.spec.ts`.
- [ ] 2.3 The 1440 and 390 comparison with the board.
