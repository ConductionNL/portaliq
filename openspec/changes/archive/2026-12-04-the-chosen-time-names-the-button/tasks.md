# Tasks: the-chosen-time-names-the-button

- [x] **T1**: `choiceSubmitLabel` kept only with its `{choice}` place; the form's button names the chosen time ("Dinsdag 16:30 uur vastleggen") — PHPUnit `InboxFormActionNormaliserTest::testAChoiceSubmitLabelNeedsItsPlace`; node `tests/inbox-form-action.spec.mjs` (`chosenTimeWords`, SchemaForm button)
- [x] **T2**: `formFields` on an inbox collection with a form action: kept within the action's fields, carried as `_source.formFields`; the message hides the other optional fields, never a required one — PHPUnit `InboxFormActionNormaliserTest::testFormFieldsKeepOnlyTheActionsFields`, `PortalInboxReaderTest::testAMessageCarriesItsFormAction`; node `formActionOf` with formFields
- [x] **T3**: learniq declares both; live on Nextcloud 34 + PostgreSQL 16 with the vo set: Fenna's mentor message asks only the time, the button reads "Deze tijd boeken", then "Dinsdag 15:50 uur vastleggen" once 15:50 is chosen, and booking is 200
