# portal-mandates Specification

## Purpose
Mandates on the portal: how a case list for someone a resident acts for reads the represented party.

## Requirements

### Requirement: A mandated case list reads the party in its typed and its bare form (REQ-MTP-001)
A case list read under a mandate MUST read each collection by the represented party in its typed form (`subject:<ref>` or `kvk:<8 digits>`) and in its bare form. A case found by both reads MUST be listed once.

#### Scenario: Linda sees her father's cases
- GIVEN Henk gave Linda a mandate, and dossiq stored Henk's case with the party `subject:henk`
- WHEN Linda opens "Mijn zaken" acting for Henk
- THEN Henk's case is listed
- @e2e exclude covered by MandatedCaseReaderTest::testTheCaseOpensUnderTheMandateThatListedIt (phpunit)

#### Scenario: A case stored with the bare party still opens
- GIVEN a case written before the typed form, with the party `henk`
- WHEN Linda opens "Mijn zaken" acting for Henk
- THEN that case is listed too, and a case found both ways is listed once
- @e2e exclude covered by PortalCaseListReaderTest::testAPartyStoredBareStillOpensTheCasesOfItsMandate (phpunit)

### Requirement: A mandate MUST name its party in a typed form (REQ-SMR-001)

Every mandate portaliq writes MUST store `onBehalfOf` as `kvk:` followed by 8 digits, or `subject:` followed by a subject reference. When reading, an untyped value of 8 digits MUST count as `kvk:<value>` and any other untyped value as `subject:<value>`.

#### Scenario: An old access-request mandate still opens the cases
- GIVEN a mandate written before this change with `onBehalfOf: "87654321"`
- WHEN its holder opens "Mijn zaken"
- THEN the mandate counts as `kvk:87654321`
- @e2e exclude covered by PortalMandateServiceTest::testAnUntypedKvkNumberReadsAsKvk (phpunit)

#### Scenario: A grant writes the typed form
- GIVEN staff grant an access request for company 87654321
- WHEN the mandate is written
- THEN its `onBehalfOf` is `kvk:87654321`
- @e2e exclude covered by PortalMandateAdminServiceTest::testTheHolderSeesWhoGaveTheMandateAndWhen (phpunit)

### Requirement: The represented party MUST see who may act for it (REQ-SMR-002)

A business session MUST see every mandate and open invitation whose `onBehalfOf` is its own KVK number, and a person every one whose `onBehalfOf` is their own subject reference. Each entry MUST show who, the label, the end date or "zonder einddatum", and the state. The party MUST come from the session. A session acting under a mandate MUST NOT see or manage the represented party's list.

#### Scenario: Jan-Willem's company list
- GIVEN Slagerij Van der Berg (KVK 12345678) gave mandates to Petra van der Berg and Administratiekantoor Kramer, and invited Tom Visser
- WHEN Jan-Willem, signed in with eHerkenning for that company, opens "Machtigingen"
- THEN he sees Petra and Kramer as "Actief" with their end dates, and Tom Visser as "Wacht op antwoord"

#### Scenario: Another company's mandate is not found
- GIVEN a mandate on behalf of KVK 87654321
- WHEN the session of KVK 12345678 asks to revoke it
- THEN the answer is 404 and the mandate stays active
- @e2e exclude covered by PortalMandateAdminServiceTest::testAnotherPartysMandateIsNotFound (phpunit)

### Requirement: A party MUST invite, never look up, the person it authorises (REQ-SMR-003)

Portaliq holds no BSN, so a person who never signed in cannot be named. "Iemand machtigen" MUST ask for an email address, a scope and an optional end date in the future, MUST mail the invitation link to that address only, and MUST NOT ask for a BSN or look a person up by name. The mandate MUST be written only when the invitee signs in and accepts, for the account that accepted, with the invitation's terms. The inviter MUST NOT be able to accept their own invitation.

#### Scenario: The invitation form
- GIVEN a party opens "Iemand machtigen"
- WHEN the form shows
- THEN it asks for an email address, a scope (all cases, or chosen case types of the portal) and an optional end date typed as day, month and year
- AND the scope's words ("Alle zaken", or the titles of the chosen case types) stand in for a label (board Machtigen)
- AND after sending, the invitation link goes to the email address only and the secret is not answered to the inviter

#### Scenario: The inviter cannot accept their own invitation
- GIVEN an invitation Jan sent from his own session
- WHEN Jan himself opens the link and accepts
- THEN no mandate is written and the answer is that he cannot accept his own invitation
- @e2e exclude covered by PortalMandateAdminServiceTest::testTheInviterCannotAcceptAndAnInvitationIsSpentOnce (phpunit)

#### Scenario: Tom accepts
- GIVEN an invitation from KVK 12345678 to tom@example.nl for "Mag alleen bezwaren indienen en volgen", valid until 30 June 2027
- WHEN Tom signs in with DigiD and accepts it
- THEN a mandate exists with holder `subject:<Tom's subjectRef>` on behalf of `kvk:12345678` with that label, scope and end date
- AND the company list shows Tom as "Actief"
- @e2e exclude covered by PortalMandateAdminServiceTest::testTomAcceptsAndTheMandateCarriesTheTerms (phpunit)

#### Scenario: A private person authorises their daughter
- GIVEN H. Bakker signs in with DigiD and invites linda@example.nl to act for him on all cases
- WHEN Linda Bakker signs in and accepts
- THEN a mandate exists with holder `subject:<Linda's subjectRef>` on behalf of `subject:<H. Bakker's subjectRef>`
- AND H. Bakker's list shows Linda as "Actief"

#### Scenario: An end date in the past is refused
- GIVEN the invitation form with end date 1 January 2026
- WHEN the party sends it on 2 October 2026
- THEN no invitation is sent and the form names the end date
- @e2e exclude covered by PortalMandateAdminServiceTest::testAnInvitationNeedsAnAddressAndAFutureEndDate (phpunit)

### Requirement: Either side MUST be able to end a mandate (REQ-SMR-004)

The represented party MUST be able to revoke a mandate, revoke an open invitation and set or move the end date to a future date. The holder MUST be able to stop their own mandate. Each end MUST record who and when. A revoked or expired mandate MUST grant nothing from the next request on, and an acting-for choice under it MUST fall back to acting for oneself.

#### Scenario: Linda stops acting for her father
- GIVEN Linda Bakker holds a mandate on behalf of H. Bakker and is acting under it
- WHEN she chooses "Machtiging stoppen" and confirms
- THEN the mandate is revoked with Linda as `revokedBy`
- AND her next page shows her own cases and no acting-for bar
- @e2e exclude covered by PortalMandateAdminServiceTest::testTheCompanyRevokesKramerAndTheHolderStopsItsOwn (phpunit) and tests/mandates-page.spec.mjs 'stopping a held mandate asks first, and acting under it falls back to yourself' (node)

#### Scenario: The company revokes Kramer
- GIVEN Administratiekantoor Kramer holds an active mandate from KVK 12345678
- WHEN Jan-Willem chooses "Intrekken" for it
- THEN Kramer's next request reads no case of KVK 12345678
- @e2e exclude covered by PortalMandateAdminServiceTest::testTheCompanyRevokesKramerAndTheHolderStopsItsOwn (phpunit)

### Requirement: A company MUST hold the mandate it accepts (REQ-SMR-005)

When an eHerkenning session for a company accepts an invitation, the mandate's holder MUST be `kvk:<that company's 8-digit number>`. Every eHerkenning sign-in for that KVK number MUST then carry the mandate. A DigiD session MUST hold the mandate it accepts as `subject:<its subjectRef>`. A mandate without `holder` MUST count as held by `subject:<its subjectRef>`. The case timeline MUST still name the person who acted, as "{name}, namens {party}".

#### Scenario: Kramer's colleague acts under the company's mandate
- GIVEN Administratiekantoor Kramer (KVK 87654321) accepted a mandate from KVK 12345678 through an eHerkenning sign-in by Anna
- WHEN her colleague Bas signs in with eHerkenning for KVK 87654321
- THEN Bas can act for KVK 12345678 within the mandate's scope
- @e2e exclude covered by tests/Unit/Service/Identity/PortalMandateServiceTest.php::testACompanyMandateReachesEverySignInForThatKvk and ::testANarrowMandateCoversOnlyTheTypesItNames (phpunit)

#### Scenario: The timeline names Bas, not the company
- GIVEN Bas adds a document to a case of KVK 12345678 under that mandate
- WHEN the represented company opens the case timeline
- THEN the entry reads "Bas …, namens Slagerij Van der Berg"

#### Scenario: An old mandate keeps its holder
- GIVEN a mandate written before this change, with `subjectRef` and no `holder`
- WHEN that account signs in
- THEN the mandate counts as held by `subject:<that subjectRef>`
- @e2e exclude covered by PortalMandateServiceTest::testAMandateWithoutHolderIsHeldByItsSubject (phpunit)

### Requirement: A mandate MUST move only forward through its states (REQ-SMR-006)

An invitation MUST be pending until it is accepted, revoked or expired. Accepting a pending invitation MUST create an active mandate. An active mandate MUST become revoked when either side ends it, and expired once its end date has passed. Revoked and expired MUST be final: no route MAY make either active again, and moving the end date MUST be refused once a mandate is revoked or expired. A new mandate needs a new invitation.

#### Scenario: Pending to active
- GIVEN a pending invitation
- WHEN the invitee signs in and accepts it
- THEN the invitation reads accepted and an active mandate exists
- @e2e exclude covered by PortalMandateAdminServiceTest::testTomAcceptsAndTheMandateCarriesTheTerms (phpunit)

#### Scenario: Pending to revoked
- GIVEN a pending invitation
- WHEN the represented party revokes it
- THEN accepting the token afterwards is refused and no mandate is created
- @e2e exclude covered by PortalMandateAdminServiceTest::testARevokedOrExpiredInvitationCannotBeAccepted (phpunit)

#### Scenario: Active to revoked
- GIVEN an active mandate
- WHEN its holder stops it
- THEN it reads revoked and grants nothing on the next request
- @e2e exclude covered by PortalMandateAdminServiceTest::testTheCompanyRevokesKramerAndTheHolderStopsItsOwn (phpunit)

#### Scenario: Active to expired
- GIVEN an active mandate with end date 1 October 2026
- WHEN its holder signs in on 2 October 2026
- THEN it grants nothing and reads expired in both lists
- @e2e exclude covered by PortalMandateServiceTest::testAnExpiredMandateGrantsNothing (phpunit)

#### Scenario: Expired stays expired
- GIVEN an expired mandate
- WHEN the represented party sets a new end date in the future
- THEN the change is refused and the mandate stays expired
- @e2e exclude covered by PortalMandateAdminServiceTest::testAnEndedMandateCannotBeExtendedAndAPastDateIsRefused (phpunit)

### Requirement: The holder MUST see who gave a mandate and when (REQ-SMR-007)

Each mandate the session holds MUST say who gave it and on which day, as the board Machtigingen draws it: "gegeven door {party} op {date}" when the represented party gave it by accepting its invitation, and "gegeven door de gemeente op {date}" when the portal's organisation recorded it (an answered access request, or a mandate recorded by staff). The answer MUST NOT name the account that recorded it.

#### Scenario: A mandate from an invitation names the party that gave it
- GIVEN KVK 12345678 invited Tom and Tom accepted on 2 October 2026
- WHEN Tom opens "Toegang tot zaken"
- THEN his mandate reads "… · gegeven door {the company} op 2 oktober 2026 · …"
- AND the held answer carries `givenBy: party` and no `grantedBy`
- @e2e exclude covered by PortalMandateAdminServiceTest::testTheHolderSeesWhoGaveTheMandateAndWhen (phpunit)

#### Scenario: A mandate from an answered access request names the organisation
- GIVEN a clerk granted Linda's access request for H. Bakker on 12 September 2026
- WHEN Linda opens "Toegang tot zaken"
- THEN her mandate reads "… · gegeven door de gemeente op 12 september 2026 · …"
- @e2e exclude partly covered by tests/Unit/Service/Identity/PortalMandateAdminServiceTest.php::testTheHolderSeesWhoGaveTheMandateAndWhen (phpunit): the held list reports givenBy organisation and the grant date; the rendered line "gegeven door de gemeente op ..." is not driven

### Requirement: The holder MUST see how far a mandate reaches (REQ-SMR-008)

A mandate that reaches down the party tree MUST show, under "Reikt tot", one line per organisation it covers with its name and level, as the board Machtigingen draws it: level 1 is the organisation the mandate names, level 2 the ones directly below it, and so on. The organisations come from OpenRegister's tree read over the party schema named in the app config (`party_tree_register`, `party_tree_schema`, `party_tree_identity`; default `dossiq`, `kvkCompany`, `kvkNumber`). With no tree recorded the list holds only the organisation the mandate names. A group past the bound MUST NOT be listed in part.

#### Scenario: A group mandate lists the organisations below the company
- GIVEN KVK 10000000 has two organisations recorded below it in the party schema
- AND Tom holds a mandate for KVK 10000000 with reach `tree`
- WHEN Tom opens "Toegang tot zaken"
- THEN "Reikt tot" lists the company at "niveau 1, de organisatie van de machtiging" and the two others at "niveau 2, eronder"
- @e2e exclude covered by PortalPartyTreeResolverTest::testTheTreeCarriesNamesAndLevelsFromOne (phpunit)

#### Scenario: Without a recorded tree only the company is listed
- GIVEN no organisation is recorded below KVK 10000000
- WHEN Tom opens "Toegang tot zaken"
- THEN "Reikt tot" lists only the company
- @e2e exclude covered by PortalPartyTreeResolverTest::testNoTreeRecordedReachesTheCompanyAlone (phpunit)
