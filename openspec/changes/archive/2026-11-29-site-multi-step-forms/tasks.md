# Tasks: site-multi-step-forms

Four waves. Each wave is one PR to `development`. Every PR runs `npm run build:site` and stays within the 412 KiB budget, and every new string gets nl, en and en_US entries (`npm run check:l10n-js`). Each UI scenario gets a Playwright test under `tests/e2e/` that cites it with `@e2e`, so gate-19 reads the scenario as covered.

## Wave 1: the shared field layer (REQ-SMF-001, REQ-SMF-002, REQ-SMF-003)

- [x] **T1**: `src/site/components/forms/FieldShell.vue`, `LabelSuffix.vue`, `ErrorSummary.vue`, `DateInputGroup.vue` (design D1 to D4).
  - node tests: the suffix sits inside the label; the summary heading takes focus and each link focuses its field; the date group sends `yyyy-mm-dd` and refuses 31-2-2026
- [x] **T2**: `IntakeFormBlock.vue`, `c/SchemaForm.vue` + `c/SchemaField.vue` and `FormBlock.vue` use the layer. The `*` goes, `aria-required` comes, the summary replaces `SchemaForm`'s top alert and `focusFirstError()`.
  - Existing suites stay green: `check:schema-form`, `check:schema-form-file-field`, `check:intake-conditional-site` (after #1071), `check:intake-entry`
  - e2e: the absence-form error summary on a phone width, keyboard only

## Wave 2: file input, choice cards, named days (REQ-SMF-004, REQ-SMF-005)

- [x] **T3**: `FileUpload.vue` in `SchemaField.vue` (design D1). Size hint from the action's declared limit when present.
- [x] **T4**: `ActionConfigNormaliser` keeps `fieldConfigs.<field>.widget` (`choices`, `dateChoices`), `choiceOptions` (a subset of the options) and `otherLabel` and `dateChoices` count 1 to 5; `ChoiceCards.vue`; the named-day picker in `DateInputGroup.vue` (design D5). Adds `@utrecht/radio-button-css` to the form chunk only.
  - PHPUnit `ActionConfigNormaliserTest::testAWidgetHintIsKeptOnlyWhenKnown`
  - Mutation: dropping the allow-list lets `slider` through and fails the test

- [x] **T4c**: `fieldConfigs.<field>.requiredMessage` (REQ-SMF-006): `ActionConfigNormaliser` keeps it as text; `fieldErrors()` shows it for an empty required field. The summary's second line reads "Vul dit aan. Daarna kunt u verder." on every form.
  - PHPUnit `ActionConfigNormaliserTest::testARequiredMessageIsKeptAsText`; node test: the summary links the app's own words

- [x] **T4d**: `requiredFields` (REQ-SMF-023, REQ-SMF-024, D10): `RequiredFieldsNormaliser` marks the effective set; `RequiredFieldsGuard` refuses an empty required field on every submit path; the site shows a server refusal in its summary (`SchemaForm`, `AttachedActions`).
  - PHPUnit `RequiredFieldsNormaliserTest`, `RequiredFieldsGuardTest`, `ContributionControllerRequiredFieldsTest`, `PortalRowActionControllerTest::testAnEmptyRequiredFieldIsRefusedBeforeTheForward`, `GuestActionControllerTest::testAnEmptyRequiredFieldIsRefusedBeforeTheForward`; node test in `tests/site-form-widgets.spec.mjs`

## Wave 3: steps, review, confirmation (REQ-SMF-010, REQ-SMF-011, REQ-SMF-020, REQ-SMF-022)

- [x] **T5**: `PortalFormBindingResolver` passes `steps` (design D6), keeping steps that name known fields and putting loose fields in a last step.
  - PHPUnit `PortalFormBindingResolverTest::testStepsTravelWithTheForm`, `::testAStepNamingAnUnknownFieldIsDropped`, `::testLooseFieldsGetALastStep`
- [x] **T6**: `FormProgress.vue`, step navigation, per-step validation, skip of all-hidden steps, focus on the step heading, in `IntakeFormBlock.vue`.
- [x] **T7**: `ReviewList.vue`, the review step with "Wijzigen" links, the confirmation with focus on its heading (design D7).
  - e2e: a four-step form from start to confirmation, keyboard only; the "Stap 2 wijzigen" round trip
- [x] **T7b**: `ActionConfigNormaliser` keeps `steps`, `draft` and `confirmation` on a create action and on an endpoint action with `fields` (REQ-SMF-020, REQ-SMF-022); a field config's `required` alone stays dropped without a schema, `requiredFields` decides (REQ-SMF-023, done in T4d); `SchemaForm.vue` runs the same step flow; the confirmation fills `{identifier}` and `{deadline}`.
  - PHPUnit `ActionConfigNormaliserTest::testStepsNamingUnknownFieldsAreDropped`, `::testDraftRetentionIsClampedTo1To90`, `::testConfirmationKeepsOnlyText`
  - node test: a confirmation sentence with an empty placeholder is left out

## Wave 4: drafts (REQ-SMF-012, REQ-SMF-021)

- [x] **T8**: `portalDraft` schema in `lib/Settings/portaliq_register.json`; routes to save, read and delete a draft for the signed-in subject; a purge job; the button and resume landing step in `SchemaForm.vue` (design D8).
  - Amended by submit-creates-the-case-directly section 5 (decisions 180, 195, 200, 201): the draft is now the destination object in OpenRegister status `draft`; `portalDraft` and its purge job stay only until `occ portaliq:intake:drain` reports zero drafts waiting.
  - PHPUnit `PortalDraftControllerTest::testADraftIsOnlyItsOwnersToRead`, `::testSendingDeletesTheDraft`, `::testFileAnswersAreNotKept`; `PortalDraftPurgeJobTest::testAnExpiredDraftIsDeleted`
  - Route auth and IDOR gates green on the new controller — not run: hydra-gates package not installed
  - Node test `tests/site-form-drafts.spec.mjs` (button, save, resume landing step, delete on send). Playwright e2e — not run: needs a live instance
- [x] **T8b**: After `intake-conditional-questions-and-drafts` T06 lands: the same button and landing step on published forms.
  - 29 Nov 2026: intake T06/T07 (#3013) put "Opslaan en later verdergaan" and the resume on the published form (`IntakeFormBlock.vue`) over OpenRegister's `JourneyRunService`. This task adds the rest of D8 there: the button sits in the step navigation after "Volgende stap", and a resumed draft opens on the first step with a missing required answer, else on the review (`onDraftRestore` through `landingStep`, as `SchemaForm.vue` does). Node tests in `tests/intake-form-drafts.spec.mjs` (step 3 opens after steps 1 and 2, the review when nothing is missing, a one-page form only fills the answers). The embed's own form keeps its open half under intake T07.

## Validation

- [x] **T9**: `openspec validate site-multi-step-forms --strict` — valid with openspec 2.1.1, once the eight requirements over 500 characters (REQ-SMF-002, -005, -010, -020, -021, -023, -024 and the supplier-portal data-minimisation requirement) moved their edge cases into scenarios
