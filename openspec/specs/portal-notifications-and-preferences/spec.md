# portal-notifications-and-preferences Specification

## Purpose
A resident hears about a change on their case in the portal and, if they want, by e-mail or push. A message from the organisation gets an e-mail too. Every notification leads straight to the record it is about. The resident chooses per kind and per channel. Requested by TenderNed 397282; closes portaliq matrix rows `dem-tnd-notify-on-change`, `cmp-inb-email-alert`, `cas-deeplink-notify` and `cmp-inb-notif-prefs`.

## Requirements

### Requirement: A case app declares which change a resident hears about (REQ-NAP-001)

A contribution's `notifications` list SHALL accept, next to plain rule keys, a rule object naming a `ruleKey`, one of the contribution's own `collection`s and an `on` condition with a `field` that the collection projects and the operator `changed`. Portaliq SHALL drop a rule whose collection is scoped through `scopeClaim` or `via` unless the rule names its `recipients` (REQ-NAP-012), SHALL drop a rule whose field is not projected, and SHALL log it.

#### Scenario: A well-formed rule is kept
- **GIVEN** a case app declaring a rule on its cases collection for the `status` field
- **WHEN** portaliq aggregates the resident's contributions
- **THEN** the rule is kept and the plain rule keys beside it still work
- @e2e exclude Manifest normalisation; pinned by NotificationRuleNormaliserTest::testKeepsAWellFormedRule and ::testPlainStringsStillPass

#### Scenario: A rule on an unprojected field is dropped
- **GIVEN** a rule naming a field the collection does not project to residents
- **WHEN** portaliq aggregates the contributions
- **THEN** the rule is dropped and a warning names the app and the rule
- @e2e exclude Manifest normalisation; pinned by NotificationRuleNormaliserTest::testDropsAnUnprojectedField

#### Scenario: A rule on a via collection without recipients is dropped
- **GIVEN** a rule on a collection read through `via` or `scopeClaim` that names no recipients
- **WHEN** portaliq aggregates the contributions
- **THEN** the rule is dropped, and the listener does not act on it even when handed it unnormalised
- @e2e exclude Manifest normalisation; pinned by NotificationRuleNormaliserTest::testDropsARuleOnAViaCollection and ClaimAddressedChangeNoticeTest::testWithoutRecipientsAViaRuleStaysSilent

#### Scenario: A plain key nothing fires is dropped
- **GIVEN** a supplier app declaring `notifications: ["tenderPublished", "message.created", "dossiq.invoiceDue"]` as app `dossiq`
- **WHEN** portaliq aggregates the contributions
- **THEN** `message.created` and `dossiq.invoiceDue` are kept, `tenderPublished` is dropped, and a warning names the app and says how to declare the key
- @e2e exclude Manifest normalisation; pinned by NotificationRuleNormaliserTest::testDropsABareKeyNothingFires, ::testKeepsKeysSomethingFires and ::testLogsADroppedKeyWithTheApp

#### Scenario: Another app's key is dropped
- **GIVEN** app `opencatalogi` declaring `pipelinq.question.answered`
- **WHEN** portaliq aggregates the contributions
- **THEN** the key is dropped: a portalMessage carrying it is dispatched for `pipelinq` only, so it never fires for `opencatalogi`
- @e2e exclude Manifest normalisation; pinned by NotificationRuleNormaliserTest::testDropsAnotherAppsKeyAndTheKeyOfADroppedRule

### Requirement: A declared change reaches the resident's inbox (REQ-NAP-002)

When OpenRegister reports an update to a record of a collection with a change rule, and the rule's field differs between the old and the new record, portaliq SHALL write a message into the inbox of the resident whose reference the record holds at the collection's `scopeField`, and SHALL dispatch the rule's key. When the old record is not available, portaliq SHALL report nothing. A failure SHALL never fail the update.

#### Scenario: A handler changes the status
- **GIVEN** a resident with a case whose app declares a rule on `status`
- **WHEN** a handler moves the case to another status
- **THEN** the resident's portal inbox holds a new unread message saying the case has been updated
- @e2e exclude Needs a case app declaring a change rule, which the seed lacks; pinned by PortalRecordChangeListenerTest::testStatusChangeWritesAMessageAndDispatches with OpenRegister's real events

#### Scenario: An unrelated field changes
- **GIVEN** the same rule
- **WHEN** a handler changes only an internal note on the case
- **THEN** no message is written and nothing is dispatched
- @e2e exclude covered by PortalRecordChangeListenerTest::testUnchangedFieldDoesNothing (phpunit)

### Requirement: A resident is not told about their own change (REQ-NAP-003)

A change portaliq writes on the resident's behalf SHALL NOT produce a change message or a change notification for that resident.

#### Scenario: The resident corrects their own answer
- **GIVEN** a rule on a field the resident may amend
- **WHEN** the resident saves a correction from the case screen
- **THEN** no change message appears in their own inbox
- @e2e exclude covered by PortalRecordChangeListenerTest::testResidentsOwnWriteIsNotReported (phpunit)

### Requirement: A case app's message triggers an e-mail (REQ-NAP-004)

When OpenRegister reports a new record in a `kind: inbox` collection of an app that declares `message.created`, portaliq SHALL dispatch `message.created` for the resident at that collection's `scopeField`. Portaliq's own `portalMessage` records SHALL NOT be dispatched a second time.

#### Scenario: A handler writes to the resident
- **GIVEN** a case app with an inbox collection that declares `message.created`
- **WHEN** a handler writes a message to a resident
- **THEN** the resident receives the content-free e-mail nudge once
- @e2e exclude pinned by PortalRecordChangeListenerTest::testCaseAppMessageDispatches and ::testPortalMessageIsNotDispatchedTwice

### Requirement: A notification leads to the record (REQ-NAP-005)

A message or e-mail about a record SHALL carry a link that opens the portal on that record. The link SHALL survive a sign-in: a signed-out resident who follows it SHALL land on the record after signing in. The record SHALL be read through the resident's own scoped read, so a link to a record that is not theirs SHALL open nothing of it. An inbox message about a record SHALL show an "Open" button.

#### Scenario: From the e-mail to the case
- **GIVEN** a signed-out resident with an e-mail about their case
- **WHEN** they follow its link and sign in
- **THEN** the portal opens on that case
- e2e: `tests/e2e/inbox-notifications-and-preferences.spec.ts` (the target survives the sign-in); tests/open-record.spec.mjs
- @e2e exclude covered by tests/open-record.spec.mjs 'the fragment is stripped and kept through a sign-in' and 'site: a link kept across the sign-in opens the page that shows its collection' (node)

#### Scenario: A forwarded link opens nothing
- **GIVEN** a link to someone else's case
- **WHEN** a resident follows it and signs in
- **THEN** the case screen says the case is not theirs and shows none of its data
- @e2e exclude covered by tests/open-record.spec.mjs 'only a row in the resident's own scoped list is opened' and 'site: the contribution page selects the row from the resident's own rows, or says it is not there' (node)

### Requirement: The e-mail says what kind of thing happened, and nothing more (REQ-NAP-006)

The e-mail for a change rule SHALL say that something changed on the resident's record, name the collection's label and the organisation, and carry the link. It SHALL NOT carry any field value of the record.

#### Scenario: No status in the mail
- **GIVEN** a case moved to a status named "Afgewezen"
- **WHEN** the change e-mail is sent
- **THEN** the e-mail does not contain "Afgewezen" or any other field value
- @e2e exclude Mail content; pinned by NotificationDispatchJobTest::testChangeRuleTextCarriesNoCaseContent

### Requirement: The resident chooses per kind and per channel (REQ-NAP-007)

A resident SHALL be able to switch e-mail and push on or off separately for "Changes on your cases" and "New messages", for their own account only. A missing choice SHALL mean on. The existing e-mail opt-out SHALL still switch e-mail off for every kind. The portal inbox message SHALL be written whatever the choice.

#### Scenario: E-mail off for case changes
- **GIVEN** a resident who switched e-mail off for case changes
- **WHEN** a handler changes their case status
- **THEN** the inbox message is written and no e-mail is sent
- @e2e exclude covered by PortalRecordChangeListenerTest::testStatusChangeWritesAMessageAndDispatches and NotificationDispatchJobTest::testKindEmailOffSendsNoEmail (phpunit)

#### Scenario: Push on for messages
- **GIVEN** a resident with a registered device who switched push on for new messages
- **WHEN** a handler writes to them
- **THEN** a push arrives, unless their quiet hours hold it back
- @e2e exclude covered by NotificationDispatchJobTest::testKindPushOnSendsAPush and PushDeliveryServiceTest::testAPushDuringQuietHoursIsQueuedNotDropped (phpunit)

#### Scenario: Another account's choices are out of reach
- **GIVEN** a resident's session
- **WHEN** they send preferences naming another account
- **THEN** only their own account changes
- @e2e exclude covered by tests/Unit/Controller/PortalAccountSelfControllerTest.php::testPreferencesAreTheCallersOwn (phpunit: a body naming another subject or account writes only the session's own account)

### Requirement: The choices live on the inbox page (REQ-NAP-008)

The inbox page SHALL offer a "Notification settings" section with one labelled checkbox per kind and channel. The push column SHALL show only when the account has a registered device and a push transport that really delivers is bound. Saving SHALL confirm with "Your choices are saved."

#### Scenario: A resident changes a setting
- **GIVEN** a resident on the inbox page
- **WHEN** they open "Notification settings", clear "E-mail" for new messages and save
- **THEN** the page says "Uw keuzes zijn opgeslagen." (board Berichten) and the box stays cleared after a reload
- e2e: `tests/e2e/inbox-notifications-and-preferences.spec.ts`
- @e2e exclude covered in part by tests/notification-settings-save.spec.mjs (node: a save takes the server's answer and the page says "Uw keuzes zijn opgeslagen.") and tests/e2e/inbox-notifications-and-preferences.spec.ts 'switching e-mail off for case changes survives a reload' (playwright, through the API); no test clicks the checkbox for new messages in the browser

### Requirement: A change rule may reach residents by a claim (REQ-NAP-012)

A change rule MAY declare `recipients` with a `field` of the record and a `claim` of the contributing app, as a bare name or as `<app>.<name>` with the contributing app's own id. Portaliq SHALL drop a rule whose claim names another app or whose recipients are malformed. When the rule's field changes, portaliq SHALL find the active portal accounts whose `claims.<app>.<claim>` equals the record's value at `field`, SHALL read the record as each of them through the collection's own scoped read (its `scopeField`, `scopeClaim`, `via`, `filter` and `fields`), and SHALL write the inbox message and dispatch the rule's key only for an account that may read the record. A record without a value at `field` SHALL reach nobody. Delivery SHALL use the same inbox message and dispatch as REQ-NAP-002, so the resident's channel preferences apply unchanged.

#### Scenario: The guardian who booked hears that the teacher acknowledged
- **GIVEN** a booking whose `guardianRef` is the value of Fatima's claim `claims.learniq.guardianRef`, and a rule on the bookings collection with `recipients` `{"field": "guardianRef", "claim": "guardianRef"}`
- **WHEN** the teacher moves the booking from `booked` to `acknowledged`
- **THEN** Fatima's inbox holds one new message about the booking, and the rule's key is dispatched for her account only
- **AND** an account holding the same value under another app's claim, and a withdrawn account, are not told
- @e2e exclude covered by ClaimAddressedChangeNoticeTest::testTheGuardianWhoseClaimTheRecordHoldsIsTold (phpunit)

#### Scenario: Another family's guardian is not told
- **GIVEN** an account holding the claim value on the record that the collection's scoped read refuses
- **WHEN** the booking changes
- **THEN** no message is written and nothing is dispatched
- @e2e exclude Absence of a message to a second family needs two guardian sessions; pinned by ClaimAddressedChangeNoticeTest::testAnAccountThatMayNotReadTheRecordIsNotTold

#### Scenario: No claim value, no message
- **GIVEN** a booking without a `guardianRef`
- **WHEN** it changes
- **THEN** no account is looked for, no message is written and nothing is dispatched
- @e2e exclude covered by ChangeRuleNoticesTest::testNoValueOrNoRecordIdMeansNoRecipients (phpunit)

### Requirement: A change rule may say in its own words what happened (REQ-NAP-013)

A change rule MAY declare `messages`, a map from a new value of its field to a `subject` and a `body`. Each text SHALL be a non-empty string or a map of language code to string, and a `{field}` or `{field|datetime}` placeholder SHALL name a field the collection projects; portaliq SHALL drop a rule that breaks this. The message SHALL be written in the portal's language, else English, else the first text given, with placeholders filled from the record as the resident may read it; `{field|datetime}` SHALL print `d-m-Y H:i`. A new value without an entry SHALL not be reported. A rule without `messages` SHALL keep the generic text of REQ-NAP-002.

#### Scenario: The acknowledgement names the time and the teacher
- **GIVEN** the bookings rule with a Dutch message for `acknowledged` reading "De leerkracht heeft uw gesprekstijd bevestigd: {startsAt|datetime}, met {teacherName}."
- **WHEN** the teacher acknowledges the booking for 13 October 2026 at 18:00 with J. de Vries, on a portal whose language is Dutch
- **THEN** the message body reads "De leerkracht heeft uw gesprekstijd bevestigd: 13-10-2026 18:00, met J. de Vries."
- @e2e exclude covered by ClaimAddressedChangeNoticeTest::testTheGuardianWhoseClaimTheRecordHoldsIsTold (phpunit)

#### Scenario: A decline carries the teacher's note
- **GIVEN** a message for `declined` with `{declineNote}`
- **WHEN** the teacher declines with the note "Ik ben ziek"
- **THEN** the message body contains "Ik ben ziek"
- @e2e exclude covered by ClaimAddressedChangeNoticeTest::testADeclineCarriesTheTeachersNote (phpunit)

#### Scenario: A value without words is not reported
- **GIVEN** the same rule, with no message for `cancelled`
- **WHEN** the booking moves to `cancelled`
- **THEN** no message is written and nothing is dispatched
- @e2e exclude covered by ChangeNoticeTextTest::testAValueWithoutAMessageRendersNothing (phpunit)

#### Scenario: A placeholder on an unprojected field drops the rule
- **GIVEN** a message whose body names a field the collection does not project
- **WHEN** portaliq aggregates the contributions
- **THEN** the rule is dropped and the warning names the field
- @e2e exclude Manifest normalisation; pinned by NotificationRuleNormaliserTest::testDropsAForeignClaimAMalformedRecipientAndAnUnprojectedPlaceholder

### Requirement: A resident can delete their own inbox messages

A resident MUST be able to delete one or several of their own inbox messages. Portaliq's own notices MAY always be deleted; a message in an app's inbox MAY be deleted only when its collection declares `deletable: true`. The server MUST check that the (register, schema) is an inbox the resident may read, MUST check the trust level again, and MUST delete a row only when its scope field holds the resident's own reference alone and its tenant matches. Another resident's message, a message shared with someone else and an unknown id MUST answer the same 404 with nothing deleted. The page MUST ask for confirmation on the page itself before deleting, never with a browser dialog, and MUST say afterwards what was deleted or that a message could not be deleted.

#### Scenario: A parent deletes one message after confirming

- GIVEN a parent with a notice in Berichten
- WHEN she presses "Verwijderen" and then "Ja, verwijderen"
- THEN the notice is gone from her inbox and the page says "Het bericht is verwijderd."
- @e2e tests/e2e/portal-inbox-delete.spec.ts 'delete asks on the page, cancel keeps the notice, confirm removes it' and tests/inbox-delete.spec.mjs 'deleting one message asks first on the page, and Cancel deletes nothing' (node)

#### Scenario: Cancel deletes nothing
- GIVEN the question is on the page
- WHEN the parent presses "Annuleren"
- THEN nothing is deleted
- @e2e tests/inbox-delete.spec.mjs 'deleting one message asks first on the page, and Cancel deletes nothing' (node)

#### Scenario: Several messages at once
- GIVEN three notices
- WHEN the parent chooses "Alles selecteren", "Verwijderen (3 geselecteerd)" (board Berichten) and confirms
- THEN all three are deleted and the unread count follows
- @e2e tests/e2e/portal-inbox-delete.spec.ts 'select all deletes every notice after one confirmation' and tests/inbox-delete.spec.mjs 'deleting the selected messages removes them, updates the count and says so' (node)

#### Scenario: Another resident's message is never deleted
- GIVEN a message id that belongs to another resident, or is shared with one
- WHEN a parent sends a delete for it
- THEN the answer is 404 and nothing is deleted
- @e2e exclude pinned by `PortalObjectWriterDeleteTest::testItNeverDeletesARowThatIsNotTheSubjectsAlone` and `ContributionControllerTest::testDeleteMessageOfAnotherResidentIs404`

#### Scenario: An app's inbox decides
- GIVEN an app's inbox collection without `deletable: true`
- WHEN a parent sends a delete for one of its messages
- THEN the answer is 403 and the page offers no delete for it
- @e2e exclude covered by ContributionControllerTest::testDeleteMessageFromAnAppsInboxNeedsItsConsent and PortalInboxReaderTest::testEachRowSaysWhetherTheResidentMayDeleteIt (phpunit)

### Requirement: Portaliq's own notices reach the resident's inbox (REQ-NAP-009)

The inbox SHALL include the resident's own `portalMessage` notices, whether or
not a contribution declares an inbox collection over them. They SHALL be read on
`subjectRef` with the bearer session's own reference, under the same
organisation rule as every other inbox source, and SHALL show their subject,
body, date, read state and record link. A notice that a declared inbox
collection also returns SHALL appear once. Marking such a notice read SHALL
write only `read`, on the bearer's own notice.

#### Scenario: An answered question reaches the inbox
- **GIVEN** a resident who asked a question from a dossier
- **WHEN** the KCC employee posts the answer
- **THEN** the resident's inbox serves an unread notice linking to the question
- **AND** after the resident marks it read, the inbox serves it as read
- e2e: `tests/e2e/woo-journey.spec.ts` J4

#### Scenario: A matched saved search reaches the inbox
- **GIVEN** a resident with a daily saved search
- **WHEN** a new publication matches it
- **THEN** the resident's inbox serves an unread notice linking to the search
- e2e: `tests/e2e/woo-journey.spec.ts` J6

#### Scenario: Another resident's notice never appears
- **GIVEN** a notice written for another resident
- **WHEN** a resident reads their inbox
- **THEN** that notice is not in it
- e2e: `tests/e2e/portal-inbox-other-resident.spec.ts`; the per-row check is also pinned by PortalInboxReaderTest::testAnotherSubjectsPortalMessageNeverAppears

#### Scenario: A contributed inbox still merges
- **GIVEN** a case app that declares an inbox collection
- **WHEN** the resident reads their inbox
- **THEN** its messages and portaliq's own notices are in one list, newest first
- @e2e exclude covered by PortalInboxReaderTest::testMergesInboxCollectionsAcrossAppsSortedByReceivedAtDesc (phpunit)

### Requirement: A receipt, a notification mail and a task notice are written in the portal's language only

The submission receipt (`SubmissionReceiptService`), the notification e-mail and push (`NotificationDispatchJob`) and the delivered task notice and mail (`PortalTaskDeliveryJob`) MUST each be written once, in the language of the resident's portal, chosen by `PortalNoticeLanguage` the same way change notices are (REQ-NAP-010): the portal's first locale, else Dutch. They MUST NOT join two languages with " / " or a blank line. A task notice MUST find the portal through the resident's own portal account.

#### Scenario: The receipt of a portal in English
- GIVEN the organisation's portal lists `en` as its first locale
- WHEN a resident sends a form
- THEN the receipt's subject reads "Confirmation of receipt, reference WMEBV-..." and carries no Dutch line
- @e2e exclude covered by SubmissionReceiptServiceTest::testTheReceiptIsInThePortalsLanguageOnly (phpunit)

#### Scenario: The notification mail of a portal with no locale
- GIVEN the organisation's portal names no locale
- WHEN a notification mail is sent
- THEN subject and body are Dutch only
- @e2e exclude pinned by `NotificationDispatchJobTest::testSendsAContentFreeEmailAndLogsASentAttempt` and `::testTheEmailIsInThePortalsLanguageOnly`

#### Scenario: A task notice in the resident's portal language
- GIVEN the resident's portal account belongs to an organisation whose portal lists `en` first
- WHEN a task is delivered to their portal inbox
- THEN the notice is English only
- @e2e exclude pinned by `PortalTaskDeliveryJobTest::testAnInboxNoticeIsInThePortalsLanguageOnly` and `::testAskMailIsInThePortalsLanguageOnly`

### Requirement: A change notice is written in the portal's language only (REQ-NAP-010)

The inbox message portaliq writes for a declared change rule SHALL be written in
one language: the first locale of the organisation's portal, or Dutch when the
portal names none or cannot be read. Its subject and body SHALL NOT hold the same
text in two languages.

#### Scenario: A portal that publishes in English first
- **GIVEN** an organisation whose portal has locales `en`, `nl`
- **WHEN** a handler changes a field a change rule listens to on a resident's case
- **THEN** the message subject is "Z-2026-1 has been updated" and holds no Dutch
- @e2e exclude the portal language is per organisation config; pinned by tests/Unit/Listener/PortalRecordChangeListenerTest.php testTheNoticeIsInThePortalsLanguageOnly

#### Scenario: A portal without a language
- **GIVEN** an organisation whose portal names no locale, or whose portal cannot be read
- **WHEN** the same change happens
- **THEN** the message subject is "Z-2026-1 is bijgewerkt" and holds no English
- @e2e exclude an unreadable portal cannot be staged on a live instance; pinned by tests/Unit/Listener/PortalRecordChangeListenerTest.php testWithoutAPortalLanguageTheNoticeIsDutch

### Requirement: The inbox badge counts the unread messages the inbox shows (REQ-NAP-011)

When the inbox has loaded its rows, on the React portal and on the Vue site, the unread badge SHALL show the number
of loaded rows not marked read, also when notices arrived after sign-in.

#### Scenario: Notices written after sign-in
- **GIVEN** a resident signed in with 2 unread messages
- **AND** a background job writes 6 more notices for them
- **WHEN** they open the inbox
- **THEN** the badge says 8
- @e2e exclude covered by tests/inbox-unread.spec.mjs 'the unread count is the number of loaded rows not marked read' (node)

### Requirement: The inbox does not repeat the open link in the text (REQ-NAP-012)

A notice body MAY end with a web address, because the same text is the e-mail. When the Vue site's inbox shows a row
with an "Open" button, it SHALL NOT show a web address in the body that leads where that button leads (a link into
the site naming the same record with `#open=` or the same route with `?route=`), nor the words that only introduce
it. In a list line it SHALL keep the line's title. Every other address SHALL stay as written.

#### Scenario: An answered question
- **GIVEN** a pipelinq notice "Er is een antwoord op uw vraag "X". Lees het antwoord hier: <site>#open=pipelinq/myQuestions/<id>"
- **AND** its record link is that question, which a page of the resident shows
- **WHEN** the resident opens the inbox
- **THEN** the row reads "Er is een antwoord op uw vraag "X"." and has "Openen"
- @e2e exclude covered by tests/inbox-open-link.spec.mjs 'an answered question reads without its link and its lead-in' (node)

#### Scenario: An address that leads elsewhere
@e2e exclude Node: tests/inbox-open-link.spec.mjs (an address that leads somewhere else than "Open" stays, word for word)
- **GIVEN** a notice whose address leads to another record or route than its "Open" button
- **WHEN** the resident opens the inbox
- **THEN** the body shows the address as written

### Requirement: The inbox shows other site addresses as named links (REQ-NAP-013)

Every other http(s) address in a notice body that leads into this site (the page's own origin, under
`/apps/portaliq/site`) SHALL show in the Vue site's inbox as a link with a name, never as a raw address. In a list
item ("- Title: <url>", on its own line or after a sentence) the title SHALL be the link, and the mark "- " and ": <url>" SHALL go. After a lead-in ending in a colon, the
link's name SHALL take the lead-in's place. The name SHALL be "Bekijk de publicatie" for a `?route=/publicatie/<id>`
address and "Bekijk de link" for any other. An address outside this site SHALL stay plain text. A link with a
`?route=` SHALL open through the site's own navigation.

#### Scenario: A published decision
- **GIVEN** the notice "Wij hebben het besluit ... gepubliceerd. Lees het besluit en de openbaar gemaakte documenten hier: <site>?route=/publicatie/<id>"
- **WHEN** the resident opens the inbox
- **THEN** the row reads "Wij hebben het besluit ... gepubliceerd." followed by the link "Bekijk de publicatie"
- @e2e exclude covered by tests/inbox-open-link.spec.mjs 'the decision notice names its publication link in place of the lead-in' (node)

#### Scenario: An address outside this site
- **GIVEN** a notice body with an address on another origin, or outside `/apps/portaliq/site`
- **WHEN** the resident opens the inbox
- **THEN** the address shows as plain text and no link is made of it
- @e2e exclude covered by tests/inbox-open-link.spec.mjs 'an address outside this site stays plain text, never a link' (node)

### Requirement: Another app's notice with a declared rule key MUST be sent by email (REQ-WJE-006)

A `portalMessage` MAY carry `ruleKey`. When a `portalMessage` is created outside
portaliq's own writes with a `ruleKey`, portaliq SHALL dispatch that rule key
for the app named before its first dot, for the message's subject. The email
SHALL go only when that app's contribution declares the rule key and the
resident allows email. The inbox entry SHALL stand in every case. No Berichtenbox send SHALL be
queued for it (hydra #730: not in this journey). This holds
for `pipelinq.question.answered`, `dossiq.wooRequest.published` and
`opencatalogi.savedSearch.matched`. Implements hydra `woo-citizen-journey`
"Every answer, decision and alert MUST reach the resident through portaliq's
notice path".

#### Scenario: An answer to a question
- **GIVEN** pipelinq declares `pipelinq.question.answered` and a resident with email on
- **WHEN** pipelinq writes a `portalMessage` for them with that rule key
- **THEN** the message is in their inbox and an email is queued for `pipelinq.question.answered`
- test: PHPUnit `tests/Unit/Listener/PortalRecordChangeListenerTest.php` ("foreign message with a declared key")

#### Scenario: A message borrowing another app's key
- **GIVEN** opencatalogi does not declare `pipelinq.question.answered`
- **WHEN** a `portalMessage` with that key is written
- **THEN** the dispatch is asked for app `pipelinq` only, so opencatalogi's contribution never sends it
- @e2e exclude covered by PortalRecordChangeListenerTest::testAppFromTheRuleKey (phpunit)
- test: PHPUnit `tests/Unit/Listener/PortalRecordChangeListenerTest.php` ("app from the rule key")

#### Scenario: portaliq's own message
- **GIVEN** portaliq writes a change notice itself
- **WHEN** the created event arrives
- **THEN** nothing is dispatched a second time
- test: PHPUnit `tests/Unit/Listener/PortalRecordChangeListenerTest.php` ("own message not dispatched twice")
- @e2e exclude covered by tests/Unit/Listener/PortalRecordChangeListenerTest.php::testOwnMessageNotDispatchedTwice (phpunit)

### Requirement: A receipt names the moment in words of the portal's language

The ontvangstbevestiging written after a portal submission SHALL name the moment of receipt in the portal's language and the instance's time zone, as a date in words and a time to the minute. The machine fields (`receivedAt`, `submittedAt`) SHALL stay ISO 8601.

#### Scenario: A Dutch portal's receipt
@e2e exclude the receipt is written server-side; covered by SubmissionReceiptServiceTest::testTheReceiptNamesTheMomentInTheReadersWords
- **GIVEN** a Dutch portal on an instance in Europe/Amsterdam
- **WHEN** a resident submits at 07:41 UTC on 16 October 2026
- **THEN** the receipt reads "ontvangen op 16 oktober 2026 09:41"
- **AND** its `receivedAt` is "2026-10-16T07:41:00+00:00"

### Requirement: A notice may name its sender's role, what it is about, and one action

An inbox collection MAY name a sender role field, an about field with an optional link field, and an action field holding a label and a page address. The site MUST show the role under the sender's name, "Over:" with the about value (as a link when given), and on the opened notice one button with the action's label. A button whose address is not a page of the same portal MUST NOT be rendered.

#### Scenario: Petra's question about Tuesday
- **GIVEN** learniq projects sender role "Praktijkopleider, Bakker Techniek BV", about "Uren week 40" and action `{label: Uren aanpassen, href: /mijn/bpv-uren/2026-09-29}`
- **WHEN** Milan opens the notice
- **THEN** he reads the role line, "Over: Uren week 40", and the button "Uren aanpassen" that opens that day
- @e2e exclude covered by tests/site-inbox-fields.spec.mjs 'Petra's question shows the role, the about line and the action button' (node)

#### Scenario: An address outside the portal
- **GIVEN** an action whose address is `https://example.org/pay`
- **WHEN** the notice is opened
- **THEN** no button is shown
- @e2e exclude covered by tests/site-inbox-fields.spec.mjs 'an action outside the portal draws no button' (node)

### Requirement: The inbox may be filtered by tabs and marked read at once

The inbox page MAY declare tabs: all, unread with its count, and one tab per declared value of a collection field. "Alles als gelezen markeren" MUST mark only the shown messages read, through each collection's own read field.

#### Scenario: Unread (2)
- **GIVEN** Milan has two unread notices of six
- **WHEN** he opens Berichten
- **THEN** the tab reads "Ongelezen (2)" and shows those two
- @e2e exclude covered by tests/site-inbox-fields.spec.mjs 'the tabs are all, unread with its count and one per tab value' (node)

### Requirement: A portal may draw a message's sender and record on one line

A portal MAY ask (`inboxFromLine: true`) that each row of its messages page shows who sent the
message and the record it is about as one line under the message text, '{sender} · bij {record}',
the record a link to its page when the message carries one; the separate sender line and 'Over:'
line above the text MUST then not be shown. With only a sender the line MUST be the sender; with
only a record it MUST read as the 'Over:' line. Without the setting, or with any value other than
true, the page MUST keep the separate lines.

#### Scenario: board warmtepompacademie/Berichten
- **GIVEN** the Warmtepompacademie portal sets `inboxFromLine: true`
- **AND** a notice from 'Rob Maas, administratie' about 'inschrijving I-2026-0412'
- **WHEN** the employer opens Berichten
- **THEN** under the notice's text one line reads 'Rob Maas, administratie · bij inschrijving I-2026-0412', the enrolment a link to its page
- **AND** no 'Over: inschrijving I-2026-0412' line is shown
- @e2e exclude covered by tests/site-inbox-fields.spec.mjs 'a portal that asks for inboxFromLine shows sender and record on one line under the text' (node)

#### Scenario: a portal without the setting
- **GIVEN** a portal without `inboxFromLine`
- **WHEN** a resident opens Berichten
- **THEN** the sender and the 'Over:' line stay above the text
- @e2e exclude covered by tests/site-inbox-fields.spec.mjs 'a portal that asks for inboxFromLine shows sender and record on one line under the text' (node, check:site-inbox-fields)

### Requirement: An inbox shows a conversation once, with its earlier messages under the opened one

An inbox collection MAY name a `threadField`: the field of a message holding the id of the message
that opened its conversation. The row MUST carry that value as `thread`; a message without it opens
its own conversation. The messages page MUST list each conversation once, by its newest message,
and its tabs MUST count conversations, each tab naming its count ("Alle (6)", "Facturen (1)"). An opened message MUST show "Earlier in this conversation"
with the other messages of its conversation, newest first, each with its sender, date and text. A
collection without `threadField` MUST read as before: every message its own row.

#### Scenario: board zuidwaard/PtMessages
- **GIVEN** pipelinq declares `threadField: parentTicket` on `myMessages`
- **AND** Wilma's question of 30 November, Kees's answer of 1 December and Kees's message of today form one conversation
- **WHEN** Wilma opens Berichten
- **THEN** the list shows that conversation once, by Kees's message of today
- **AND** the tabs read "Alle (6)", "Nieuw (2)", "Over mijn project (4)" and "Facturen (1)"
- **AND** opening it shows "Eerder in dit gesprek" with Kees on 1 December and Wilma on 30 November

#### Scenario: a collection without a thread field
- **GIVEN** an inbox collection without `threadField`
- **WHEN** a resident opens Berichten
- **THEN** every message is its own row, and an opened message shows no earlier messages
- @e2e exclude covered by tests/inbox-conversations.spec.mjs 'a list without a thread field reads as before' (node) and tests/inbox-conversations.spec.mjs 'a message alone in its conversation shows no earlier block' (node)

### Requirement: News reaches a resident only after they opt in (REQ-NAP-014)

A notice whose rule key is an app's key with `news` as its last part (`<app>.news`,
`<app>.<part>.news`) SHALL be of the kind `news`. For this kind a missing choice SHALL mean off:
the notice SHALL be sent on a channel only when the resident stored `true` for it, and the
account-wide e-mail opt-out SHALL still win. Its e-mail SHALL say only that the organisation has news
and link to it. The inbox's notification settings SHALL show a News row, unchecked until chosen, only
when a contribution on the portal declares a news rule; without one the row SHALL NOT be shown.
There SHALL be no SMS choice while no SMS transport exists.

#### Scenario: News without a choice is not sent
- **GIVEN** pipelinq declares `pipelinq.news` and Wilma made no news choice
- **WHEN** pipelinq writes her a portal message with rule key `pipelinq.news`
- **THEN** no e-mail is sent and no notification row is logged
- @e2e exclude pinned by PHPUnit NotificationDispatchJobTest::testNewsIsSentOnlyAfterTheResidentOptsIn and NewsNoticeKindTest; live check recorded in the archived change (5 Dec 2026)

#### Scenario: A resident who opted in gets the news e-mail
- **GIVEN** Wilma switched News on for e-mail
- **WHEN** pipelinq writes her a portal message with rule key `pipelinq.news`
- **THEN** she gets an e-mail "Nieuws van Zuidwaard" with a link, and nothing of the message's text
- @e2e exclude pinned by PHPUnit NotificationDispatchJobTest::testNewsIsSentOnlyAfterTheResidentOptsIn; live check recorded in the archived change (5 Dec 2026)

#### Scenario: No row for news that nobody sends
- **GIVEN** no contribution on the portal declares a news rule
- **WHEN** a resident opens the notification settings
- **THEN** the settings show "Wijzigingen in uw zaken" and "Nieuwe berichten" only
- @e2e exclude covered by tests/notification-settings-rows.spec.mjs 'a portal where no app sends news shows the two default rows only' (node)

### Requirement: A portal may show its messages as a list beside the open message

A portal that sets `inboxSplit` SHALL show its inbox as a list in a column, with tabs for all
messages, the new (unread) ones and those with an attachment, each tab with its count, and the chosen
message open beside the list with its sender, title, when it came in, what it is about, its text,
its attachments and a way to mark it read. Until the resident chooses, the newest unread message
SHALL be open, else the newest. Choosing an unread message SHALL mark it read. The line under the
heading MAY carry `{count}` and `{unread}`. A portal without `inboxSplit` MUST keep its inbox as it
was.

#### Scenario: Fenna opens her Berichten
- **WHEN** Fenna has six messages, two unread, and the kvk site sets `inboxSplit` with the intro "Je hebt {count} berichten, {unread} zijn nieuw."
- **THEN** the line reads "Je hebt 6 berichten, 2 zijn nieuw.", the tabs read Alle 6 and Nieuw 2, and "Bevestiging van je inschrijving", the newest unread, is open beside the list
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'the line under the heading takes the counts' (node)

#### Scenario: Fenna chooses another message
- **WHEN** Fenna chooses "We hebben nog een document nodig voor Marktplein 4"
- **THEN** that message opens beside the list and is marked read, and the Nieuw count drops by one
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'the newest unread message opens until the resident chooses one' and 'a message read and then marked unread again is new on the tabs again' (node, check:site-inbox-split)

#### Scenario: A portal without the split
- **WHEN** the zuiddrecht site does not set `inboxSplit`
- **THEN** its inbox shows the cards, the bulk delete and its tabs as before
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'only a portal with inboxSplit draws the split, and its styles hang on that class' (node, check:site-inbox-split)

### Requirement: A portal may put a mark before the note in the open message
A portal whose `inboxSplit` declares `detailNoteIconPath` SHALL draw that SVG path (24 px grid) as a
decorative 20 px mark in the primary colour before the detail note. A value that is not an SVG path
SHALL be dropped. Without the key the note SHALL be drawn as before.

#### Scenario: Mijn KVK shows the shield before its safety note
- GIVEN mijn-kvk declares the shield-check path as `detailNoteIconPath`
- WHEN Fenna opens a message in Berichten
- THEN the note starts with the petrol shield and its text starts 12 px after it

#### Scenario: a value that is not a path draws no mark
- GIVEN a portal declares `"/><script>` as `detailNoteIconPath`
- WHEN the shell is projected
- THEN `detailNoteIconPath` is empty and the note has no mark
- @e2e exclude covered by PortalShellTest::testTheInboxFromLineIsOnOnlyWhenThePortalSaysTrue (phpunit)

### Requirement: A message may carry what it is about, its own facts and a note on its files
A portaliq message MAY carry `about`, `details` (label and value) and `fileNote`. The split inbox SHALL
show `about` before the moment in the list and as the Over row of the open message, SHALL list each
`details` entry with a label and a value after the Afzender and Bijlage rows, and SHALL show `fileNote`
under the name of each file. A message without them SHALL show as before.

#### Scenario: Fenna's registration confirmation
- GIVEN her confirmation carries about "HR-2026-0412", a detail "Ook per post" and a file note
- WHEN she opens it
- THEN the list line reads "HR-2026-0412 · vandaag 09.14 uur", the open message lists Over, Afzender,
  Bijlage and Ook per post, and the Bijlage card shows the note under the file name

### Requirement: A split inbox may mark its file, download and settings with an icon
A portal MAY set `inboxSplit.fileIconPath`, `downloadIconPath`, and `settingsIconPath`, each an SVG path on a 24 px
grid. The inbox SHALL draw them in the file's square, before the download button's label and before the notice
settings toggle, which then stands as one row, icon and label centred. A list row's attachment mark SHALL be an
inline icon. Anything but an SVG path SHALL draw nothing.

#### Scenario: no icons configured
- GIVEN a portal without these keys
- WHEN the split inbox shows
- THEN the file square is plain and the buttons carry their labels only
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'the file mark, download icons, download at the end and compact file buttons are opt-in' (node, check:site-inbox-split)

### Requirement: A split inbox may repeat the download at the end and draw compact file buttons
With `inboxSplit.downloadAtEnd` the open message's download button SHALL stand again at its end, before
the read button. With `inboxSplit.compactFileButtons` Openen and Downloaden on an attachment SHALL take
`--pq-inbox-split-file-button-height` (40px when unset). Both SHALL be off by default.

#### Scenario: mijn-kvk
- GIVEN mijn-kvk sets both
- WHEN Fenna opens her confirmation
- THEN "Brief downloaden (pdf)" stands at the top and at the end, and Openen and Downloaden are 40px high

### Requirement: The open message is read whichever arrives first
With `inboxSplit.readOnOpen`, the message the split inbox opens by itself SHALL count as read whether the
portal's settings or the messages arrive first.

#### Scenario: the settings arrive after the messages
- GIVEN the messages load before the portal's inboxSplit
- WHEN the portal's settings arrive with readOnOpen
- THEN the open message is marked read
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'the split inbox offers mark unread only when the portal opts in, and readOnOpen watches the open id' (node, check:site-inbox-split)

### Requirement: A split inbox may open an attachment in a new tab
A split inbox whose portal sets `inboxSplit.openFiles` SHALL offer "Openen" beside "Downloaden" on
each attachment of the open message. "Openen" SHALL fetch the file through the same scoped download
and show it in a new tab opened on the click. Without the option only "Downloaden" SHALL be offered.

#### Scenario: Fenna opens her registration letter
- GIVEN mijn-kvk sets `openFiles` and her confirmation carries the letter
- WHEN she chooses "Openen" on the Bijlage card
- THEN the letter shows in a new tab
- @e2e exclude covered in part by tests/inbox-open-file.spec.mjs 'choosing Openen fetches the letter into the tab opened on the click' and tests/site-inbox-split.spec.mjs 'an attachment offers Open beside Download only when the portal opts in (inbox-open-file)' (node); how the api writes the file into the tab is not asserted

#### Scenario: the download is refused
- GIVEN the file cannot be fetched
- WHEN the resident chooses "Openen"
- THEN the new tab closes and the inbox says the download did not work
- @e2e exclude covered by tests/inbox-open-file.spec.mjs 'a refused download closes the tab and says it did not work' (node: the tab closes and downloadFailedFor names the message, which shows the download-failed line)

### Requirement: A resident may mark a message unread again
The portal SHALL let a resident set one of their own inbox messages unread again, with the guards
of mark-read: an inbox collection the subject may read, its trust level re-checked, and a write of
only `read: false` on the subject's own row (another resident's message, or none, answers 404). An
inbox collection that keeps its own read date SHALL refuse with 409 and write nothing. A split inbox
whose portal sets `inboxSplit.markUnread` SHALL offer "Markeer als ongelezen" on a read open message.

#### Scenario: Fenna marks the confirmation unread
- GIVEN mijn-kvk sets `markUnread` and Fenna has read "Bevestiging van je inschrijving"
- WHEN she chooses "Markeer als ongelezen"
- THEN the message is unread again and the Nieuw tab counts it
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'a message read and then marked unread again is new on the tabs again' and 'the split inbox offers mark unread only when the portal opts in' (node, check:site-inbox-split)

#### Scenario: an app inbox with its own read date
- GIVEN an inbox collection that names `messageFields.readAt`
- WHEN a resident asks to mark one of its messages unread
- THEN the answer is 409 `unread_not_supported` and nothing is written
- @e2e exclude covered by ContributionControllerTest::testMarkUnreadRefusesACollectionWithItsOwnReadDate (phpunit)

### Requirement: A resident may archive a message
The portal SHALL let a resident archive one of their own inbox messages, and take it out of the
archive again, with the guards of mark-read: an inbox collection the subject may read, its trust
level re-checked, and a write of only the collection's own archive field (`messageFields.archived`),
true to archive and false to take it back, on the subject's own row (another resident's message, or
none, answers 404). An inbox collection that names no archive field SHALL refuse with 409
`archive_not_supported` and write nothing. The inbox row SHALL carry `archived`, true only when that
field holds true.

#### Scenario: Fatima archives the upgrade plan
- GIVEN the Mijn Conduction inbox collection names `messageFields.archived`
- WHEN Fatima chooses "Archiveer" on "Plan voor de upgrade naar Nextcloud 32"
- THEN only that field is written true on her own message and the row reads `archived: true`
- @e2e exclude covered by ContributionControllerTest::testArchiveWritesOnlyTheDeclaredArchiveFieldOnTheSubjectsOwnMessage (phpunit)

#### Scenario: an inbox without an archive field
- GIVEN an inbox collection that names no `messageFields.archived`
- WHEN a resident asks to archive one of its messages
- THEN the answer is 409 `archive_not_supported` and nothing is written
- @e2e exclude covered by ContributionControllerTest::testArchiveRefusesACollectionWithoutAnArchiveField (phpunit)

### Requirement: The message a split inbox opens by itself may count as read
A split inbox whose portal sets `inboxSplit.readOnOpen` SHALL mark the message it opens by itself
read, as it does for a message the resident chooses. Without the option it SHALL stay unread until
chosen.

#### Scenario: Mijn KVK opens the newest unread message
- GIVEN mijn-kvk sets `readOnOpen`
- WHEN Fenna opens Berichten
- THEN the newest unread message opens, counts as read, and offers "Markeer als ongelezen"
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'the newest unread message opens until the resident chooses one' and the readOnOpen / mark-unread tests (node, check:site-inbox-split)

### Requirement: The inbox list marks a message the sender waits on the resident for
A `portalMessage` with `waitsForYou: true` SHALL carry a "Wacht op jou" badge after its line in the
list beside the open message, drawn in the set's waiting-badge tokens. A message without the flag
SHALL carry no badge.

#### Scenario: KVK waits for Fenna's lease
- GIVEN "We hebben nog een document nodig voor Marktplein 4" has `waitsForYou: true`
- WHEN Fenna opens Berichten
- THEN that message's line ends with "Wacht op jou"
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'a message the sender waits on the resident for is marked in the list (inbox-waits-for-you)' (node)

### Requirement: Portaliq's own message may carry files
A `portalMessage` whose sender set `withFiles: true` SHALL be listed in the inbox with the files on
its object (`_files`: id, name, size), and the resident SHALL be able to download each through the
scoped download of portaliq's own message source. The download SHALL first read the message on the
bearer's own subjectRef; a message that is not the bearer's, or does not exist, SHALL get the same
404 as every other refused download. A message without `withFiles` SHALL be listed without a file
lookup.

#### Scenario: Fenna opens the confirmation of her registration
- GIVEN her "Bevestiging van je inschrijving" message has the letter PDF and `withFiles: true`
- WHEN she opens it in Berichten
- THEN the message shows the letter as an attachment and its download button
- AND downloading it serves the PDF
- @e2e exclude covered in part by tests/Unit/Service/PortalInboxReaderTest.php::testAnOwnMessageWithFilesListsThem (phpunit: a portal message with `withFiles: true` carries its files and its own collection for the download); no test downloads the PDF itself

#### Scenario: another resident's message
- GIVEN a portalMessage of another resident with a file
- WHEN Fenna asks for that file through the download route
- THEN she gets 404 `not_found` and no byte of the file
- @e2e exclude covered by ContributionControllerTest::testAForeignOwnMessageFileIs404 (phpunit)

### Requirement: A split inbox may filter by record and answer in the open message

A portal's `inboxSplit` MAY lay out its list and open message beyond the texts (board
frankendesk/PtMessages). `listTitle` and `listUnread` (each with a per-language map, both taking
`{count}` and `{unread}`) SHALL head the list. `tabs` SHALL choose which fixed tabs show (all,
unread, files) and in what order, and `tabNames` / `tabNamesByLanguage` name them. `recordTabs`
SHALL add one filter per record (`about`) that has an unread message, showing that record's
messages. `tabCounts: false` SHALL leave the counts off. `tabStyle: pills` SHALL draw the tabs as
round filters. `itemSender` SHALL start a row's line with its sender. `fromLine` SHALL head the open
message with one line, "Van <sender> · <moment> · hoort bij <record>", with the record linked to
its page, in place of the sender, received line, top buttons and facts. `bodyBubble` SHALL put the
text in a tinted bubble. `reply` SHALL show the app's answer form inside the open message: only the
answer text, labelled "Uw antwoord", with "Document toevoegen" and "Verstuur antwoord", and the
subject kept from the message. `endActions: false` SHALL leave the read buttons off the end of the
open message. Without these keys the split inbox MUST draw as before.

#### Scenario: Noor opens her Berichten on Mijn Lindenmark
- **WHEN** Noor has five messages, two unread (about LM-2026-00871 and LM-2026-00794), and the site sets the board's layout
- **THEN** the list is headed "Postvak (5)" with "2 ongelezen", the filters read Alles, Ongelezen, LM-2026-00871 and LM-2026-00794 without counts, and the first row's line reads "Team Bevolkingsregister · LM-2026-00871 · vandaag …"
- **AND** the open message is headed "Van Team Bevolkingsregister · vandaag … · hoort bij LM-2026-00871", the case number linking to her case

#### Scenario: Noor filters on one case
- **WHEN** Noor chooses the filter LM-2026-00794
- **THEN** the list shows the two messages about that case only
- @e2e exclude covered by tests/site-inbox-split.spec.mjs 'a portal names its fixed tabs and adds one per record with an unread message (board frankendesk/PtMessages)' (node)

#### Scenario: Noor answers in the open message
- **WHEN** the message's app lets her answer and she types her answer and presses "Verstuur antwoord"
- **THEN** the answer is sent with the message's subject and case, and the form says it was sent
- @e2e exclude covered by tests/inbox-reply.spec.mjs 'the reply is sent without its files, then each file goes into the new reply' and 'the reply control renders closed, and sending closes it with the confirmation' (node)

#### Scenario: The kvk split inbox is unchanged
- **WHEN** the kvk site sets `inboxSplit` without layout keys
- **THEN** its tabs read Alle, Nieuw and Met bijlage with their counts, and its open message keeps its head, buttons and read button
- @e2e exclude covered by PortalInboxSplitLayoutTest::testWithoutLayoutKeysNothingChanges (phpunit)

### Requirement: A portal may word what an empty inbox shows

A portal's `inboxSplit` MAY carry `empty` with a sentence (`title`), a line
under it (`lede`), a mark (`iconPath`, an SVG path) and at most two buttons
(`actions`, each a label and an in-site route), each text optionally per
language. While the inbox holds no message the portal SHALL show that card in
the page language instead of its plain "No messages." line; without a
sentence the plain line SHALL stay. A button whose route is not an in-site
path and a mark that is not an SVG path SHALL be left out.

#### Scenario: A client with no messages yet

- GIVEN mijn-conduction words its empty inbox "Je hebt nog geen berichten" with "Naar je tickets"
- WHEN a signed-in client with no messages opens Berichten
- THEN the inbox shows the mark, the sentence, the line under it and the button to their tickets
- @e2e exclude covered by tests/inbox-empty-state.spec.mjs 'mijn-conduction words its empty inbox' and 'the inbox draws the empty state before its plain line' (node), and tests/Unit/Service/Cms/PortalInboxEmptyStateTest.php::testTheBoardsEmptyStateIsKept (phpunit: the sentence, its line, the mark and the button to the tickets reach the page)

#### Scenario: A portal that words nothing

@e2e exclude Covered at the projection by tests/Unit/Service/Cms/PortalInboxEmptyStateTest.php::testWithoutASentenceThereIsNone (phpunit: a portal that declares no sentence projects no empty state). The plain "No messages." line in the page is not driven there.

- GIVEN a portal without `inboxSplit.empty`
- WHEN a resident with no messages opens the inbox
- THEN the inbox shows its plain "No messages." line

### Requirement: The empty inbox may place a live widget beside it

A portal's `inboxSplit.empty` MAY carry `aside`, a public live site widget
(`widgetKey` and its plain `props`) the empty inbox SHALL draw beside its card
on a wide screen and under it on a narrow one, such as the people who read a
client's message. A key that is not a public site widget SHALL draw nothing.

#### Scenario: A client sees who reads their first message

- GIVEN mijn-conduction places nlOwnPeople "Wie leest je bericht" beside its empty inbox
- WHEN a signed-in client with no messages opens Berichten
- THEN the people of their organisation's team stand beside the empty inbox card
- @e2e exclude covered by tests/inbox-empty-state.spec.mjs 'mijn-conduction places its team beside the empty inbox' and 'the empty inbox keeps a public live widget beside it', and tests/own-people.spec.mjs 'the widget is registered, signed-in only, and reads its own rows' (node), and tests/Unit/Service/Cms/PortalInboxEmptyStateTest.php::testTheWidgetBesideItIsKept (phpunit)

#### Scenario: A key that is no public widget

- GIVEN a portal whose `inboxSplit.empty.aside` names a key that is not a public site widget
- WHEN a resident with no messages opens the inbox
- THEN the empty inbox card stands alone
- @e2e exclude covered by tests/inbox-empty-state.spec.mjs 'the empty inbox keeps a public live widget beside it' and tests/Unit/Service/Cms/PortalInboxEmptyStateTest.php::testTheWidgetBesideItIsKept (node, phpunit: an aside whose key is no public site widget is dropped, so the card stands alone)

### Requirement: A split inbox may show the sender's initials before each conversation

A portal's `inboxSplit` MAY set `itemAvatar` to `round` or `hex`; any other
value MUST draw nothing. With it, each listed conversation that has a sender
MUST start with a decorative badge (hidden from assistive technology) holding
the sender's initials: the first letter of the first word and of the last
word, in capitals, punctuation left out; the badge of an unread conversation stands in the
portal's primary colour and that of a read one is pale. The open conversation MUST show the same badge beside its text. A conversation without a sender
MUST draw no badge.

#### Scenario: The list shows the sender's initials in a hexagon

- **GIVEN** mijn-conduction's inbox with `inboxSplit.itemAvatar: "hex"`
- **WHEN** a conversation from "Noor de Vries" is listed
- **THEN** it starts with a hexagonal badge reading "NV"
- **AND** a conversation from "Conduction support" reads "CS"
- **AND** the open conversation shows the same badge beside its text

#### Scenario: Without the option no badge is drawn

- **GIVEN** a portal whose `inboxSplit` has no `itemAvatar`, or an unknown one
- **WHEN** its inbox lists conversations
- **THEN** no badge is drawn and the rows keep their earlier layout

### Requirement: A split inbox may head each conversation with its sender and moment

A portal's `inboxSplit` MAY set `itemHead` to `sender`; any other value MUST
keep the subject as the first line. With it, each listed conversation MUST
start with a head line holding its sender (the sender's role, else the source
app's label) on the left and when it came in on the right, with the subject
under it; the grey line under the subject MUST then hold only the record, so
the sender and moment are not written twice. A conversation with neither a
sender nor a moment MUST draw no head line.

#### Scenario: The list heads a conversation with its sender and moment

- **GIVEN** mijn-conduction's inbox with `inboxSplit.itemHead: "sender"`
- **WHEN** a conversation from "Noor de Vries" about "T-2026-0871" that came in today at 10:12 is listed
- **THEN** its first line reads "Noor de Vries" on the left and "vandaag 10:12" on the right
- **AND** the subject stands under it
- **AND** the grey line reads only "T-2026-0871"

#### Scenario: Without the option the subject comes first

- **GIVEN** a portal whose `inboxSplit` has no `itemHead`, or an unknown one
- **WHEN** its inbox lists conversations
- **THEN** no head line is drawn and the rows keep their earlier layout

### Requirement: A split inbox may search its conversations

A portal's `inboxSplit` MAY set `search: true` (only a boolean true counts).
With it, the split inbox MUST draw a labelled search field above its tabs, and
the listed conversations MUST be those on the chosen tab whose subject, sender,
record or text holds every word typed, ignoring case and accents. An empty
search MUST keep every conversation of the tab. With a search that matches
nothing the list MUST say so in its own sentence. Without `search` no field is
drawn.

#### Scenario: An empty search keeps every conversation

- **GIVEN** mijn-conduction's inbox with `inboxSplit.search: true` and seven conversations
- **WHEN** the client has typed nothing, or only spaces
- **THEN** all seven conversations are listed, newest first

#### Scenario: A search keeps the conversations that hold every word

- **GIVEN** the same inbox
- **WHEN** the client types "support 0871"
- **THEN** only the conversation from Conduction support about ticket T-2026-0871 is listed
- **AND** typing "zoe" also finds a conversation from "Zoë Smit"

### Requirement: The open thread draws the client's own posts apart

An inbox collection MAY name a `directionField`; each row MUST then serve that
field's value as `direction`, and a malformed field name MUST be dropped. In
the open thread of a split inbox (`inboxSplit.threadPosts`), a post whose
`direction` is `inbound` (written by the client) MUST be drawn with a pale
badge and a pale bubble; every other post keeps the primary colour.

#### Scenario: The client's own reply is pale

- **GIVEN** pipelinq's portal messages collection naming `directionField: "direction"`
- **AND** an open thread with Noor's message (direction outbound) and Fatima's reply (direction inbound)
- **WHEN** the client opens the conversation in mijn-conduction
- **THEN** Fatima's reply has a pale badge and a pale bubble
- **AND** Noor's message keeps the primary colour

#### Scenario: Without a direction field nothing changes

- **GIVEN** an inbox collection without `directionField`
- **WHEN** its rows are served
- **THEN** no row gains a `direction` key and every post is drawn as before
- @e2e exclude covered by InboxMessageFieldsTest::testWithoutADirectionFieldNoRowGainsADirectionKey (phpunit)
