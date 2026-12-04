# Tasks: a-message-carries-its-answer-form

- [x] **T1**: `formAction` on an inbox collection is kept only when it names a create action of the same contribution; each message of it carries `_source.formAction` — PHPUnit `InboxFormActionNormaliserTest`, `PortalInboxReaderTest::testAMessageCarriesItsFormAction`
- [x] **T2**: A collection options provider keeps a plain `startsField`; `widget: timeChoices` stays only over such a provider — PHPUnit `ActionOptionsNormaliserProvidersTest::testACollectionProviderKeepsAPlainStartsField`, `FieldWidgetNormaliserTest::testTimeChoicesNeedsACollectionWithItsMoment`
- [x] **T3**: `TimeChoices`: the options as radio cards under their day ("Dinsdag 13 oktober", "16:30 uur"), in start order; the options carry `startsAt` from the provider — node `tests/inbox-form-action.spec.mjs`
- [x] **T4**: The inbox draws the message's form inside it (not the link action beside it), sends it through the scoped create, and reads the inbox again after sending — node `tests/inbox-form-action.spec.mjs` (`formActionOf`)
- [x] **T5**: learniq declares `formAction: bookConferenceSlotAsPupil` on `studentConferenceNotices` and asks its time as `timeChoices` over `startsAt`; live on Nextcloud 34 + PostgreSQL 16 with the vo set: Fenna's Berichten shows the times inside the mentor message and booking one takes the message off the list
