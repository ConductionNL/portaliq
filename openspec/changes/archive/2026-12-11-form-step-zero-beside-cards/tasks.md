# Tasks: form-step-zero-beside-cards

- [x] **T1**: register: portalFormBinding 0.11.0 (`progress: line`, `progressFrom`, `aside`, `stepButtons`, `helpLink`, statement `step`), portal 0.95.0 (statement `links`, `translations`), register 0.211.0 — PHPUnit `PortaliqRegisterConfigTest`
- [x] **T2**: `PortalFormBindingResolver` carries the settings; `FormStatements` carries `step`, `links`, `translations`; `PortalIntakeController` adds `applicantName` from the resident's own portal account — PHPUnit `PortalFormBindingResolverTest::testTheRenderCarriesTheLineTheCardsAndTheStepButtons`, `FormStatementsTest::testAStatementCarriesItsStepItsLinksAndItsTranslations`
- [x] **T3**: the intake form draws the line, the cards, the step buttons and the statements on their step, and checks them before the step is left — `tests/form-step-zero-cards.spec.mjs`
- [x] **T4**: the cards and step buttons in the reader's language, numbering and tone kept — `tests/form-step-zero-cards.spec.mjs`, `tests/form-in-reader-language.spec.mjs`
- [x] **T5**: configuration of MijnOverheid (voorbeeld)'s Woo form after board rijkshuisstijl/PtForm, nl + en — PHPUnit `MinistryWooFormTest`
- [x] **T6**: live on Nextcloud 34 + PostgreSQL 16 as Esther van Dam, nl and en: step 0 as the board, refusal without the statements, step 1, review without statements, submit files the case
