# Tasks: zuidwaard-quote-form

- [x] T01 `display: radios` draws a choice as a radio list (fields.js showsRadios, IntakeFormBlock).
- [x] T02 `type: checkbox` draws one tick (FieldShell checkbox layout, IntakeFormBlock, start value false, review "Ja"); TickAnswer (a shaped answer in PortalFieldChecks) accepts any value and stores a boolean; FormStepsRun keeps a step note; FormConfirmationSummary leaves an unticked box out.
- [x] T03 A step's note carries items and shows under the step's questions (steps.js stepNote, IntakeFormBlock).
- [x] T04 Zuidwaard example set: the quote form and its binding to a pipelinq lead (zuidwaard.d/10-quote-form.json); pipelinq lead declares intakeAnswers.
- [x] T05 Site page /offerte-aanvragen (nl, en): the form at 8 columns beside the board's aside.
- [x] T06 Tests: tests/quote-form-fields.spec.mjs, PortalFieldChecksTest; live on NC 34 + PG16 (a submit becomes a lead).
