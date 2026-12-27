# portal-form-identity Specification

## Purpose
A portal form can ask for more than a sign-in: a signature, a verified e-mail
address, a second person who co-signs, Yivi attributes, an employee filling it
in for a resident or company, a file and a place. Boards FormMap, FormFields,
CoSign, WooRequestSent, FormSignIn and PtFormSettings. Created by the archived
change resident-identity-in-forms.

## Requirements

### Requirement: A resident can sign a form (REQ-RIF-001)

A field of type `signature` SHALL offer a drawing box with "Opnieuw tekenen" and a single-pointer alternative to type the name instead. The signature SHALL be stored as an image on the submission. The server MUST refuse an empty signature for a required field.

#### Scenario: Signing with a finger
- **WHEN** the organiser draws a signature on a phone and sends the street party form
- **THEN** the submission holds the signature image and the case app receives it

#### Scenario: Typing instead of drawing
- **WHEN** a keyboard user chooses "Typ uw naam in plaats van te tekenen" and types "Sanne de Vries"
- **THEN** the field counts as signed and the image shows the typed name
- @e2e exclude covered by tests/identity-in-forms.spec.mjs 'the signature box offers the typed name as an alternative to dragging' and 'a typed name is drawn as the signature, and an empty one is no signature' (node)

### Requirement: A form can require a verified e-mail address (REQ-RIF-002)

An `email` field with `verify: true` SHALL send a six-digit code to the address, valid for 15 minutes and for at most 5 tries, with a new code available after 60 seconds. The server MUST refuse a submission whose verified field holds an address that was not verified in the same draft or session.

#### Scenario: The right code
- **WHEN** Sanne enters the code from the mail within 15 minutes
- **THEN** the field shows the address as checked and the form can be sent
- @e2e exclude covered by PortalEmailVerificationTest::testARightCodeAnswersAProofAndTheCodeIsKeptOnlyAsAHash (phpunit)

#### Scenario: An unverified address
- **WHEN** a submission arrives with a verified field whose address never received a matching code
- **THEN** the server refuses it and names the field
- @e2e exclude covered by PortalEmailVerificationTest::testOnlyVerifyFieldsNeedAProof and PortalSubmissionChecksTest::testEmailVerification (phpunit)

### Requirement: A form can require a second person to co-sign (REQ-RIF-003)

A binding with `cosign.required` SHALL, when its destination declares `intakeObligations`, create the
case at once with one entry there for the co-signer: the kind (`cosign.kind`, default `cosign`), the
co-signer's name and e-mail, the due day (`cosign.deadlineDays`, default 14), state `awaiting`, and
`claimDigest`, the lower-case hex sha256 of the invitation's code upper-cased with everything but A-Z
and 0-9 removed. The code itself MUST NOT be stored. The co-signer SHALL get an invitation mail with
the code, the due day and a link that names the case and the kind; they sign in with their own DigiD
at level substantial, see the request read-only and choose "Mede-ondertekenen" or "Weigeren". The
portal SHALL forward the read and the answer to the case app with the co-signer's signed subject
assertion and the code; the case app binds the first subject with the matching code and refuses the
case's own subject. The submitter's confirmation and case SHALL show "Wacht op mede-ondertekening door
{naam}" until the answer. The portal MUST NOT hold a submission itself: a destination that does not
declare `intakeObligations` cannot keep the co-signer, so the portal SHALL refuse that submit with
`cosign_unavailable` and create nothing, and a co-sign link that names no case SHALL be answered as
not found.

#### Scenario: Henk co-signs
- **WHEN** Sanne submits a Woo request that needs co-signing and Henk signs in with his DigiD, ticks "Ik heb de aanvraag gelezen en onderteken mee." and chooses "Mede-ondertekenen"
- **THEN** Sanne's case, created when she submitted, records Henk's signature and no longer says it waits

#### Scenario: Co-signing your own request
- **WHEN** the submitter opens the co-sign link and signs in with the same DigiD
- **THEN** the portal refuses the co-signature
- @e2e exclude covered by PortalCosignControllerTest::testEachRefusalHasItsStatus (phpunit)

#### Scenario: A wrong code
- **WHEN** somebody signs in with DigiD and opens the co-sign page of Sanne's case with a code that is not the one mailed to Henk
- **THEN** the portal answers that the request is not found, and nothing changes on the case
- @e2e exclude covered by PortalCosignControllerTest::testEachRefusalHasItsStatus (phpunit)

#### Scenario: The deadline passes
- **WHEN** nobody co-signs before 22 October 2026
- **THEN** the case app marks the entry expired and applies its kind's rule, and the submitter sees it on the case

#### Scenario: A destination that cannot keep the co-signer
- **WHEN** Sanne submits a form that needs co-signing whose destination does not declare `intakeObligations`
- **THEN** the portal refuses the submit as unavailable and no case and no held request exist
- @e2e exclude covered by PortalIntakeControllerTest::testACoSignedFormTheCaseCannotTakeIsRefusedAndNotDelivered (phpunit)

### Requirement: A resident can sign in with Yivi and share only what the form asks (REQ-RIF-004)

An organisation SHALL be able to route a `yivi` sign-in through its broker. A form MAY name `yiviAttributes`; the form SHALL list those attributes before the Yivi app opens and prefill the named fields from the disclosed values. The session MUST hold only the disclosed attributes, and a form whose `minTrust` exceeds the level the broker states MUST NOT open.

#### Scenario: Name and e-mail from Yivi
- **WHEN** a form asks for full name and e-mail and the resident discloses them in Yivi
- **THEN** the name and e-mail fields are filled and nothing else about the resident is stored
- @e2e exclude covered by YiviAttributesTest::testNameAndEmailFillTheirFieldsAndNothingElseIsKept (phpunit)

#### Scenario: Not enough assurance
- **WHEN** a form needs level substantial and the broker states basic for the Yivi session
- **THEN** the form does not open and says which sign-in it needs
- @e2e exclude covered by PortalIntakeControllerTest::testAFormDoesNotOpenForASessionBelowItsLevelAndNamesTheLevel (phpunit)

### Requirement: An employee can fill in a form for a resident or company (REQ-RIF-005)

A binding with `staffMayFill` SHALL show "Voor medewerkers" on its sign-in choice. A Nextcloud user in the portal's desk group SHALL be able to continue as Inwoner (by BSN, with BRP prefill), Bedrijf (by KvK number) or under their own name with the applicant noted. The submission and the delivery SHALL record the applicant and the employee as `filledBy`. Every BSN or KvK lookup MUST write an audit line naming the employee.

#### Scenario: At the desk
- **WHEN** an employee continues as Inwoner with Sanne's BSN and sends the Woo request
- **THEN** the case names Sanne as applicant and the employee as the one who filled it in, and the audit log has the lookup
- @e2e exclude covered by PortalIntakeControllerTest::testAnEmployeeSendsTheFormForAResidentAndBothAreRecorded and OnBehalfFillingTest::testAPersonLookupIsAuditedWithTheEmployeeAndTheBrp (phpunit)

#### Scenario: Not in the desk group
- **WHEN** a Nextcloud user outside the desk group tries "Inloggen met werkaccount"
- **THEN** the portal refuses staff mode
- @e2e exclude covered by DeskSessionControllerTest::testAUserOutsideTheDeskGroupIsRefused (phpunit)

### Requirement: A request form may ask for a file

A form field of type `file` MUST render as the NL Design System file input in a dashed zone that reads
"Sleep een bestand hierheen of" before a "Kies een bestand" button and takes a file dropped on it as the
input would (board FormMap), with its limit under it ("Hoogstens 2 MB per bestand.", left out when the
field's own description says the limit), list each chosen file by name with a button that removes it, and hold
each file in the answers as `{name, type, size, data}`, `data` a base64 data address, so the app that
receives the request receives the file with it. `multiple: true` allows up to five files; otherwise a
new file replaces the old. A file over 2 MiB MUST NOT be taken, and the field MUST say which one. The
server MUST refuse a value that is not such a list, more than five files, a file without a name, a
`data` that is not a base64 data address, and a file over 2 MiB, and MUST store only the four keys. The
review MUST name the files.

#### Scenario: "Plattegrond van het feest" on "Buurtfeest aanvragen"
@e2e exclude Checked in node: tests/intake-file-field.spec.mjs; server in PHPUnit PortalFieldChecksTest::testAFileAnswerIsCheckedAndStoredInOneShape
- GIVEN the published form "Buurtfeest aanvragen" with the file field "Plattegrond van het feest"
- WHEN Sanne chooses plattegrond.pdf and sends the request
- THEN the review lists "plattegrond.pdf" and the submission holds the file as a data address

#### Scenario: A file dropped on the zone
- GIVEN the same field, which takes one file
- WHEN Sanne drops two photos on the dashed zone
- THEN the first is chosen as if she had picked it with "Kies een bestand", and the inbox reply's file button, which declares no zone, is unchanged
- @e2e exclude covered by tests/intake-file-field.spec.mjs 'a file dropped on the zone is chosen; one only when the field takes one' (node)

### Requirement: A request form may ask for a place

A form field of type `location` MUST render an address search, a sketch map with a marker the resident
clicks, drags or moves with the arrow keys, and a "Gekozen plek" line (board FormMap). The answer MUST be
`{address, point}`: the address is the place, the point is the marker on the sketch as fractions of its
size, or null. The map MUST be drawn without a map service. The server MUST check that shape and store only
those two keys; the review MUST name the address.

#### Scenario: "Waar is het buurtfeest?" on "Buurtfeest aanvragen"
@e2e exclude Checked in node: tests/intake-location-field.spec.mjs
- GIVEN the published form "Buurtfeest aanvragen" with the location field "Waar is het buurtfeest?" and the portal's address lookup on
- WHEN Sanne searches "2801 AB 12", drags the marker to the corner of the street and sends the request
- THEN "Gekozen plek" and the review show the address the lookup found, and the submission holds it with the marker's point

#### Scenario: A place described in words
@e2e exclude Checked in node: tests/intake-location-field.spec.mjs
- GIVEN the same field
- WHEN Sanne types "Speelveld achter de school", which is no postcode and house number
- THEN the text is kept as the place, with or without a marker

#### Scenario: The server keeps the place in one shape
@e2e exclude Checked in PHPUnit PortalFieldChecksTest::testAPlaceAnswerIsCheckedAndStoredInOneShape
- WHEN a submission carries a place that is a plain text, an empty address, an address over 300 characters or a point outside 0 to 1
- THEN the field is refused, and an accepted place is stored as its trimmed address and its point only
