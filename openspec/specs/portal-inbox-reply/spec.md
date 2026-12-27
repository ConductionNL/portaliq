# portal-inbox-reply Specification

## Purpose
A resident answers a message from the organisation from their portal inbox, adds files to the answer, and opens the files that came with a message. The answer lands in the case app's own message store, linked to the case the message was about. Closes portaliq matrix rows `cmp-inb-reply` and `cmp-inb-attach`.

## Requirements

### Requirement: An inbox collection declares its reply (REQ-IRA-001)

A `kind: inbox` collection MAY declare `reply` naming one of the same contribution's create actions, the fields carried from the message into the reply, and the field that prefills the subject. Portaliq SHALL drop a declaration whose action is not such a create action, and SHALL keep only carried fields the action whitelists and the collection projects. A message from a collection without a reply declaration SHALL show no reply control.

#### Scenario: A message the case app lets you answer
- **GIVEN** a case app whose inbox collection declares its reply action
- **WHEN** a resident opens their inbox
- **THEN** each message from that collection shows a "Reageren" button (board MessageDetail)
- @e2e exclude covered by PortalInboxReaderTest::testOnlyAMessageWithAReplyDeclarationCarriesIt (phpunit)

#### Scenario: A receipt cannot be answered
- **GIVEN** a receipt message in portaliq's own inbox collection, which declares no reply
- **WHEN** the resident opens their inbox
- **THEN** the receipt shows no "Reageren" button
- @e2e exclude covered by InboxReplyTest::testCollectionWithoutReplyIs404 and PortalInboxReaderTest::testOnlyAMessageWithAReplyDeclarationCarriesIt (phpunit)

### Requirement: The reply is built on the server from the resident's own message (REQ-IRA-002)

`POST /portal/api/inbox/{register}/{schema}/{id}/reply` SHALL prove the message is the resident's with the same checks as marking it read, SHALL set every carried field from the original message and ignore the client's value for it, and SHALL write the reply through the same pipeline as any portal create: defaults, scope stamping, `minTrust` and the cross reference guard. A message that is not the resident's SHALL get the same 404 as one that does not exist.

#### Scenario: The reply lands on the right case
- **GIVEN** a handler's message about case Z/2026/09128 in a resident's inbox
- **WHEN** the resident replies to it
- **THEN** the case app holds a new message from the resident linked to case Z/2026/09128
- @e2e exclude covered by InboxReplyTest::testReplyCarriesTheCaseFromTheMessage (phpunit)

#### Scenario: A tampered case reference is overwritten
- **GIVEN** a reply request whose body names another case
- **WHEN** the server builds the reply
- **THEN** the reply carries the case of the original message
- @e2e exclude covered by InboxReplyTest::testClientCaseIdIsOverwritten (phpunit)

#### Scenario: Someone else's message cannot be answered
- **GIVEN** a message addressed to another resident
- **WHEN** a resident posts a reply to its id
- **THEN** the portal answers 404 and nothing is written
- @e2e exclude covered by InboxReplyTest::testForeignMessageIs404 (phpunit)

### Requirement: Files go with the reply (REQ-IRA-003)

The reply form SHALL offer the reply action's declared file fields, honouring their accepted types and size limit, and SHALL upload the files into the reply after it is written. When a file fails after the reply was written, the portal SHALL keep the reply and SHALL say which file was not added.

#### Scenario: A resident sends a photo with the answer
- **GIVEN** a reply action whose `attachments` field is a declared file field accepting images
- **WHEN** the resident writes an answer, adds a photo and presses "Send"
- **THEN** the reply is written, the photo is attached to it, and the form says "Uw reactie is verstuurd."

#### Scenario: A file fails after the text arrived
- **GIVEN** a reply with two files, the second of which the server refuses
- **WHEN** the resident sends it
- **THEN** the reply and the first file exist, and the form names the second file as not added
- @e2e exclude covered by tests/inbox-reply.spec.mjs 'a file that fails after the text arrived is named, and the reply stays' (node)

### Requirement: Files that came with a message open (REQ-IRA-004)

For an inbox collection that declares `filesDownload`, the inbox SHALL list each message's attached files and SHALL let the resident download them through the scoped download. A collection that does not declare it SHALL list no files.

#### Scenario: A handler's attachment opens
- **GIVEN** a handler's message with an attached letter, in a collection that declares `filesDownload`
- **WHEN** the resident opens their inbox and presses the letter
- **THEN** the letter downloads
- @e2e exclude covered by tests/inbox-attachments.spec.mjs 'pressing a file downloads it with the message id and its collection' (node)

### Requirement: A message may carry the app's own form to answer it

A `kind: inbox` collection MAY name `formAction`, the id of one of the same contribution's `type: create` actions. Portaliq SHALL drop a `formAction` that names anything else, and SHALL drop it on any other kind of collection. Each message of such a collection SHALL carry the action's id, and the inbox SHALL draw that action's form inside the message, sent through the same scoped create as any action form, instead of the message's own link action. After the form is sent the inbox SHALL be read again.

#### Scenario: The mentor's invitation holds its times
- **GIVEN** learniq's mentor-talk notice collection names `bookConferenceSlotAsPupil` as its form action
- **WHEN** Fenna opens her Berichten
- **THEN** the message "Kies een tijd voor het mentorgesprek" shows the free times and a button that books the chosen one (board vaartveld/Berichten)
- @e2e exclude partly covered by tests/inbox-form-action.spec.mjs 'TimeChoices: a fieldset per day, a radio per time, the chosen one sends its value' and 'SchemaForm: the button names the chosen time when the action gives it words for it' (node): the times are listed per day with one radio each and the button names the chosen time; booking it and the message in a live Berichten page are not driven

#### Scenario: Booking settles the message
- **GIVEN** Fenna chose a time inside the message
- **WHEN** she books it
- **THEN** the booking is written as hers by learniq's own rules and the invitation leaves her Berichten

#### Scenario: A foreign action is dropped
- **GIVEN** an inbox collection whose `formAction` names an update action, or an action of no contribution
- **WHEN** the manifest is normalised
- **THEN** the collection carries no `formAction` and its messages show no form
- @e2e exclude covered by InboxFormActionNormaliserTest::testDropsAnythingElse (phpunit)

### Requirement: A time may be asked as radio cards under its day

An action field whose options come from a collection MAY ask `widget: timeChoices` when the provider names `startsField`, the field holding each option's moment. Portaliq SHALL draw the options as radio cards under the day each falls on, days and times in start order, each day as its weekday, day and month and each time as hour and minute in the site's language. Portaliq SHALL drop the widget on a field whose provider names no `startsField`.

#### Scenario: Two days of times
- **GIVEN** free times on Tuesday 13 October 16:10 and 16:30 and Thursday 15 October 18:30
- **WHEN** the field is drawn in Dutch
- **THEN** it shows "Dinsdag 13 oktober" over "16:10 uur" and "16:30 uur", then "Donderdag 15 oktober" over "18:30 uur"
- @e2e exclude covered by tests/inbox-form-action.spec.mjs 'timeDays: the times under their day, in start order, a time without a moment last' (node)

### Requirement: The button may name the chosen time

An action MAY declare `choiceSubmitLabel`, a text with a `{choice}` place. When the form has a `timeChoices` question with an answer, its submit button SHALL read that text with the chosen time's weekday and clock time in the site's language in the place. Without an answer the button SHALL read the action's `submitLabel`. Portaliq SHALL drop a `choiceSubmitLabel` that is not a text with the place.

#### Scenario: Tuesday half past four
- **GIVEN** the booking declares `{choice} vastleggen` and Fenna chose Tuesday 16:30
- **WHEN** the message's form is drawn in Dutch
- **THEN** the button reads "Dinsdag 16:30 uur vastleggen" (board vaartveld/Berichten)
- @e2e exclude covered by tests/inbox-form-action.spec.mjs 'SchemaForm: the button names the chosen time when the action gives it words for it' (node)

### Requirement: A message may ask only some of its form's fields

An inbox collection with a `formAction` MAY name `formFields`, the fields of that action the message asks. Portaliq SHALL keep only fields the action whitelists. The message SHALL hide every other optional field of the form and SHALL always show a required one.

#### Scenario: The note stays on the booking page
- **GIVEN** the mentor notice names `formFields: [slotId]` and the booking also has an optional note
- **WHEN** Fenna opens her Berichten
- **THEN** the message asks only the time, and the booking page still asks the note
- @e2e exclude covered by tests/inbox-form-action.spec.mjs 'formActionOf: formFields hides the other optional fields, never a required one' (node)
