# report-without-an-account Specification

## Purpose
Someone reports wrongdoing without saying who they are, keeps a code, and
comes back with it to read the answer. Their identity, where they gave one,
is revealed only by the custodian the organisation named, on a motivated
request that is recorded. Requested by the dossiq competitor analysis,
ledger row 13.33, and obliged by the Wet bescherming klokkenluiders for a
municipality and for any employer with fifty people or more.

## Requirements

### Requirement: A report is accepted without an account (REQ-RWA-001)

The portal SHALL accept a report on a declared reporting surface without a
session, without an e-mail address and without any verification of the
reporter. It SHALL NOT create an account, SHALL NOT require a contact
detail to submit, and SHALL NOT refuse a report because no identity was
given.

#### Scenario: A stranger files a report
- **GIVEN** a portal with a reporting surface declared
- **WHEN** someone with no account submits a report
- **THEN** the report is created and no account exists for them
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`
- @e2e exclude covered by ReportWithoutAnAccountTest::testAReportIsAcceptedWithNoAccountAndNoContactDetail (phpunit)

#### Scenario: Contact details are optional
- **GIVEN** the reporting form
- **WHEN** it is rendered
- **THEN** no contact field is required to submit
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`
- @e2e exclude covered by ReportWithoutAnAccountTest::testAReportIsAcceptedWithNoAccountAndNoContactDetail (phpunit)

### Requirement: The receipt code is issued once and is the only key back in (REQ-RWA-002)

On acceptance the portal SHALL issue a receipt code, show it once, and
state that it cannot be sent again. The code SHALL be generated from a
cryptographic source and stored only as a hash. The portal SHALL NOT offer
recovery of a lost code, and SHALL register every failed attempt to open a
thread with the throttler.

#### Scenario: The code is shown once
- **GIVEN** a report just accepted
- **WHEN** the reporter leaves the confirmation page and returns
- **THEN** the code is not shown again
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`

#### Scenario: A lost code is not recoverable
- **GIVEN** the portal's reporting surface
- **WHEN** a reporter looks for a way to recover a code
- **THEN** none is offered, and filing a new report is what is offered instead
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`
- @e2e exclude covered by ReportControllerTest::testAnAcceptedFilingAnswersTheCodeOnceAndSaysItCannotBeRecovered (phpunit)

#### Scenario: Guessing is throttled
- **GIVEN** repeated attempts with wrong codes from one caller
- **WHEN** the attempts continue
- **THEN** each is registered with the throttler and the caller is delayed
- @e2e exclude Throttler state; covered by PHPUnit

### Requirement: The conversation runs against the code, both ways (REQ-RWA-003)

A valid code SHALL open the report's thread. The reporter SHALL be able to
read what the organisation wrote and to answer it, and the handler SHALL be
able to ask a question that reaches the reporter there. The thread SHALL
show only what the contribution declares visible to the reporter.

#### Scenario: The reporter reads the answer
- **GIVEN** a report whose handler has written a reply
- **WHEN** the reporter opens the thread with their code
- **THEN** the reply is shown
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`

#### Scenario: The reporter answers a question
- **GIVEN** an open thread
- **WHEN** the reporter writes an answer
- **THEN** it reaches the case and is recorded as the reporter's
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`
- @e2e exclude covered by ReportControllerTest::testAWrittenAnswerSaysSo and ReportWithoutAnAccountTest::testAnInternalNoteNeverReachesTheReporter (phpunit)

#### Scenario: An internal note stays internal
- **GIVEN** a note the contribution does not declare visible to the reporter
- **WHEN** the reporter opens the thread
- **THEN** the note is not shown
- @e2e exclude covered by ReportWithoutAnAccountTest::testAnInternalNoteNeverReachesTheReporter (phpunit)

#### Scenario: The reporter sees where the case stands, as the app declares it
- **GIVEN** an app whose contribution lists the report's case type in `reportCaseTypes` and names a `reportThreadFacts` method
- **WHEN** the reporter opens the thread
- **THEN** the thread shows the facts that method answers for the report, a `status` fact as the pill beside the subject (board ReportConversation "In behandeling"), plain text only and ten at most; an app that declares no method shows nothing, and no other app is asked
- @e2e exclude covered by ReportThreadFactsTest and ReportControllerTest::testAnOpenedThreadCarriesTheFactsTheAppDeclaresForTheReport (phpunit)

### Requirement: Contact details are held apart from the report (REQ-RWA-004)

Where a reporter gives contact details, the portal SHALL store them as a
separate record referenced by the report, never as fields on it. A read of
the report SHALL NOT return them. A list, a search result, an export and a
notification SHALL NOT carry them.

#### Scenario: Reading the report does not read the reporter
- **GIVEN** a report whose reporter left an e-mail address
- **WHEN** a handler opens the report
- **THEN** the address is not shown
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`

#### Scenario: An export carries no identity
- **GIVEN** the same report
- **WHEN** the reports are exported
- **THEN** the export carries no contact detail for it
- @e2e exclude Export payload; covered by PHPUnit

### Requirement: Only the named custodian reveals, on a motivated request that is recorded (REQ-RWA-005)

A reveal SHALL require a request naming the report and carrying a
motivation, and SHALL be answered only by an identity holding the
custodian role the contribution declares. Every reveal SHALL write a
record naming who asked, the motivation, who allowed it, when, and what
was revealed, and SHALL raise a reveal event to the case app. A refused
request SHALL reveal nothing.

#### Scenario: The custodian allows a reveal
- **GIVEN** a motivated reveal request on a report with contact details
- **WHEN** the custodian allows it
- **THEN** the details are shown to the asker and a record names both of them
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`
- @e2e exclude covered by ReportWithoutAnAccountTest::testTheCustodianRevealsAndTheRecordNamesEverybody (phpunit)

#### Scenario: An administrator who is not the custodian cannot reveal
- **GIVEN** an instance administrator without the custodian role
- **WHEN** they try to reveal
- **THEN** it is refused and nothing is shown
- @e2e exclude covered by ReportWithoutAnAccountTest::testAnAdministratorWhoIsNotTheCustodianRevealsNothing (phpunit)

#### Scenario: A request without a motivation is refused
- **GIVEN** a reveal request carrying no motivation
- **WHEN** it is submitted
- **THEN** it is refused and no record of a reveal is written
- @e2e exclude Request validation; covered by PHPUnit

#### Scenario: A refusal is recorded too
- **GIVEN** a motivated request the custodian refuses
- **WHEN** the refusal is made
- **THEN** the request and its refusal are on the record and nothing was revealed
- @e2e exclude covered by ReportWithoutAnAccountTest::testARefusalIsRecordedAndRevealsNothing (phpunit)

### Requirement: The reporter sees where the statutory terms stand (REQ-RWA-006)

The portal SHALL render the acknowledgement term and the feedback term the
contribution declares, and where each stands for this report. It SHALL
hold no term of its own and SHALL NOT compute one from a constant in
portaliq.

#### Scenario: The acknowledgement term is visible
- **GIVEN** a report whose case type declares an acknowledgement term
- **WHEN** the reporter opens the thread
- **THEN** the term and the time left on it are shown
- e2e: `tests/e2e/a-report-without-an-account-and-a-custodian-who-may-reveal-it.spec.ts`
- @e2e exclude covered by ReportWithoutAnAccountTest::testTheTermsComeFromTheDeclarationAndNeverFromAConstant (phpunit)

#### Scenario: A reply the reporter may read meets the acknowledgement term
- **GIVEN** a report whose acknowledgement term is not met
- **WHEN** a handler writes the first message the reporter may read
- **THEN** the report records the moment as `acknowledgedAt`, and the thread shows the acknowledgement term as met
- **AND** an internal note, or a later reply, leaves that moment as it is
- @e2e exclude covered by ReportAcknowledgedOnReplyTest::testAnUnacknowledgedReportIsAcknowledgedOnce and ReportControllerTest::testAVisibleReplyAcknowledgesTheReportAndANoteDoesNot (phpunit)

#### Scenario: A reply marked as the feedback meets the feedback term
- **GIVEN** a report whose feedback term is not met
- **WHEN** a handler writes a message the reporter may read and marks it as the feedback on the report
- **THEN** the report records the moment as `feedbackAt`, and the thread shows the feedback term as met
- **AND** a reply not marked as the feedback, or a later one, leaves that moment as it is
- **AND** a message marked as the feedback that the reporter may not read is refused and nothing is written
- @e2e exclude covered by ReportAcknowledgedOnReplyTest::testMarkedFeedbackIsRecordedOnce and ReportControllerTest::testFeedbackTheReporterCannotReadIsRefusedBeforeAnythingIsWritten (phpunit)

#### Scenario: A changed declaration changes what is rendered
- **GIVEN** a case type whose feedback term is changed
- **WHEN** the reporter opens the thread
- **THEN** the rendered term is the declared one
- @e2e exclude covered by ReportWithoutAnAccountTest::testTheTermsComeFromTheDeclarationAndNeverFromAConstant (phpunit)

### Requirement: The reporting surface records nothing that identifies the reporter (REQ-RWA-007)

The reporting surface SHALL be excluded from visitor analytics by
declaration, SHALL record no client address against a report, and SHALL
make no request to a third-party challenge service. The challenge in front
of the form SHALL be the one the portal runs itself.

#### Scenario: No visitor row is written
- **GIVEN** analytics enabled on the portal
- **WHEN** someone opens the reporting surface and submits
- **THEN** no visitor row exists for that surface
- @e2e exclude covered by TrafficIngestServiceTest::testAnEventOnAnExcludedSurfaceLeavesNoRow (phpunit)

#### Scenario: Nothing leaves for a vendor
- **GIVEN** the challenge enabled on the reporting form
- **WHEN** the page is rendered and solved
- **THEN** no request leaves for a challenge vendor
- @e2e exclude Absence of an outbound call; covered by PHPUnit and the network policy test

#### Scenario: No address is stored with the report
- **GIVEN** a submitted report
- **WHEN** the stored report is read
- **THEN** it carries no client address
- @e2e exclude Stored payload; covered by PHPUnit

### Requirement: A report block offers the case types the apps declare (REQ-RWA-008)

A contribution MAY declare `reportCaseTypes`, a list of `{id, label,
register?, schema?}`: the case types the app takes a report filed without
an account on. The anonymous contributions answer SHALL carry the
well-formed entries (a non-empty id and label, each id once) and SHALL drop
the rest. When an author places a report block, the page designer SHALL
offer those case types in a picker, and a choice SHALL set the block's
`caseType`, `register` and `schema` together. Without a declaring app the
case type stays a text field. The list is configuration only: a filed
report is still checked against the case type's own declaration.

#### Scenario: An author picks the report case type
- **GIVEN** dossiq declares "Melding van een vermoeden van een misstand" in `reportCaseTypes`
- **WHEN** an author places a report block in the page designer
- **THEN** the case type field is a picker offering it, and choosing it sets the block's case type, register and schema
- @e2e exclude covered by tests/report-case-types.spec.mjs 'the report block asks for its case type with the picker' (node, check:report-pages)

#### Scenario: A malformed entry is not offered
- **GIVEN** a contribution whose `reportCaseTypes` holds an entry without an id
- **WHEN** the anonymous contributions answer is built
- **THEN** that entry is left out, and a list with nothing well-formed leaves out the key
- @e2e exclude covered by ReportCaseTypesNormaliserTest::testAttachDropsTheKeyWhenNothingIsKept (phpunit)
