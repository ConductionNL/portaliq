# Tasks: endpoint-forward-draft-schema

- [x] **T1**: the normaliser keeps `draftSchema` only on an endpoint action with a `draft`, as `{register, schema}` slugs
  - Files: lib/Contribution/EndpointDraftSchema.php, lib/Contribution/FormStepsNormaliser.php
  - Test: PHPUnit `EndpointDraftSchemaTest`
- [x] **T2**: `ActionDraft` keeps, finds and lists an endpoint action's draft on its `draftSchema`, stamped with the action's subject field
  - Files: lib/Service/Intake/ActionDraft.php
  - Test: PHPUnit `ActionDraftTest::testAnEndpointActionHoldsItsDraftOnItsDraftSchema`, `EndpointDraftSchemaTest::testTheDraftIsKeptOnTheDeclaredSchemaStampedWithTheSubjectField`
- [x] **T3**: an accepted forward discards the draft; a refused one keeps it; a failing discard never changes the answer
  - Files: lib/Controller/ContributionController.php
  - Test: PHPUnit `ContributionControllerForwardDraftTest`
- [x] **T4**: the site form resumes and offers "save for later" for an endpoint action with `draftSchema`
  - Files: src/site/components/c/SchemaForm.vue
  - Test: `node --test tests/site-form-drafts.spec.mjs` ("an endpoint action that declares draftSchema keeps its draft there")
- [x] **T5**: Live: a trainer on the esdoornveen portal saves a werkproces assessment halfway and finishes it later (learniq live lane, mbo-trainer-flows)
  - Run live 28 Nov 2026 on a sandbox Nextcloud 34 (PostgreSQL 16) with OpenRegister main, thematiq, portaliq and learniq development and the po, mbo and training example sets (the esdoornveen portal bound to the instance's organisation): learniq `tests/e2e/mbo-trainer-flows.spec.ts` 3/3. Karin opens her student, saves the assessment halfway ("Opslaan en later verdergaan", then "Opslaan en stoppen"; learniq holds no assessment), comes back, continues with her answers on the review step (Voorlopig), sends it: one submitted assessment with her judgement, on her page, and no draft left on `werkproces-assessment-draft`.
  - The run found two portaliq bugs, fixed here: the site keyed an endpoint action's draft as app 'portal' (a normalised action has no `appId` and an endpoint action no `register`), so the server never found the action and kept nothing; `SchemaForm` now takes the contributing app from `ActionBlock`. And a forward `via` read sent its target ids as an `id` filter OpenRegister ignores, so past the first 200 rows of the target schema a trainer's own student was not listed; the ids now go in `findAll()`'s `ids` selection.
