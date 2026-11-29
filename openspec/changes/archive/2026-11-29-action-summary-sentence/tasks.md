# Tasks: action-summary-sentence

- [x] **T1**: `ActionSummaryNormaliser`, called from `FormStepsNormaliser::applyToAction`; `summary` in `AttachedActionResolver::LISTED`.
  - PHPUnit `ActionConfigNormaliserTest::testASummaryNamesOnlyTheActionsOwnFields`.
- [x] **T2**: `src/site/components/forms/summary.js`; `SchemaForm.vue` shows the sentence above the send button and on the confirmation.
  - node `tests/action-summary-sentence.spec.mjs` (`check:action-summary-sentence`, in `check:specs`).
- [x] **T5**: a date answer reads as "vandaag", "morgen", "gisteren" or "maandag 12 oktober" (request of the learniq lane); node test in `check:action-summary-sentence`.
- [x] **T3a**: the learniq lane declares the summary sentence on the guardian's `createExcuseRequest` (`PortalContributionProvider`, `PARENT_EXCUSE_REQUEST_SUMMARY`, read through the old `summary` key).
- [x] **T3b**: live check of the absence form on the primary-school portal next to the MobielDetail board. — not run: needs a live instance
  - Run live 29 Nov at 390px (NC 34.0.6 + PostgreSQL 16, OpenRegister main, portaliq + learniq development, example set po, guardian Sanne Berkenberg signed in at trust substantial; recipe in portaliq#3059). Choosing Fenna, Vandaag and Ziekte puts "U MELDT · Fenna is vandaag ziek." above the send button, in Dutch, as board MobielDetail places "U meldt · Sami is vandaag de hele dag ziek." Sending posts once to the collection route (200) and "Uw meldingen" lists "Fenna · Ziekte · Ingediend". The sentence's words are learniq's (`PARENT_EXCUSE_REQUEST_SUMMARY`, read through `FormStepsNormaliser` as `answerSummary`); the board's "de hele dag" and "De melding gaat naar juf Esra." and its optional free text (learniq declares "Reden" required) are learniq's template and field config, not this change.
- [x] **T6** (decision 127): the sentence moves to `answerSummary`; `summary` becomes the start tile's string. `FormStepsNormaliser` reads the old object shape as `answerSummary`; `SchemaForm.vue` reads `answerSummary`; repair step `MoveActionSummarySentence` moves stored portalPage actions (register 0.92.0, portalPage 0.8.0).
  - PHPUnit `ActionConfigNormaliserTest::testTheOldObjectSummaryMovesToAnswerSummary`, `MoveActionSummarySentenceTest`; node `check:action-summary-sentence` (SchemaForm reads answerSummary).
- [x] **T4**: `openspec validate action-summary-sentence --strict`
