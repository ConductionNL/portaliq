## MODIFIED Requirements

### Requirement: A clerk may create an account for a register object (REQ-PIS-OBJ-001)

For staff with `portal.provision`, `POST /api/accounts/for-object` SHALL take a readable register
object, a portal offering the `nextcloud` mode and an address, find or create the Nextcloud user
whose id is that address (lower-cased), provision an active `nextcloud`-mode account for it, and
write the object's claims under `claims.portaliq`. It SHALL NOT be limited to any one register, and
its answer SHALL NOT carry a password.

#### Scenario: A new business account
- **GIVEN** a clerk with `portal.provision`, an organisation object `{tradeName: "Bakkerij De Gouden Korst", kvkNumber: "90012345"}` and a portal `mijn-kvk` offering `nextcloud`
- **WHEN** the clerk posts the object, the portal `mijn-kvk`, `fenna@example.org` and `claimFields: {kvkNumber: kvkNumber}`
- **THEN** a Nextcloud user `fenna@example.org` exists with that address as its e-mail
- **AND** an active account with `subjectRef` `fenna@example.org` and audience `supplier` is written
- **AND** its `portaliq` claims hold `organisationName` "Bakkerij De Gouden Korst", the object's register, schema and id, and `kvkNumber` "90012345"
- **AND** the answer carries the login name and `state: invited`, and no password

#### Scenario: The user already exists
- **GIVEN** a Nextcloud user `fenna@example.org`
- **WHEN** the clerk creates an account for an object with that address
- **THEN** no password is set or returned and the user's name and address are unchanged

#### Scenario: An object the clerk cannot read
- **WHEN** the object cannot be read as the clerk
- **THEN** the answer is 404 `unknown_object` and no user or account is written
- @e2e exclude covered by ObjectAccountServiceTest::testAnUnreadableObjectWritesNothing and ObjectAccountControllerTest::testARefusalHasItsStatus (phpunit)

#### Scenario: The provisioner refuses
- **GIVEN** a portal that does not offer the `nextcloud` mode
- **WHEN** the clerk creates an account
- **THEN** the answer is 409 `mode_not_offered` and the user this call created is deleted
- @e2e exclude covered by ObjectAccountServiceTest::testARefusalDeletesTheCreatedUser and ObjectAccountControllerTest::testARefusalHasItsStatus (phpunit)

#### Scenario: Without the right
- **WHEN** a user without `portal.provision` posts
- **THEN** the answer is 403 `forbidden` and nothing is read or written

### Requirement: The clerk's button shows only where a portal is named (REQ-PIS-OBJ-002)

`GET /api/accounts/for-object?portal=<slug>` SHALL answer `{available: true, portal: <slug>}`
only when that slug names a published portal offering the `nextcloud` mode and the caller holds
`portal.provision`, else `{available: false, portal: ""}`. An ask without `portal` SHALL use the
app setting `object_account_portal` (default empty). An app SHALL gate its button on this answer,
so a client without a portal shows nothing new.

#### Scenario: No portal named
- **GIVEN** `object_account_portal` is empty and the ask names no portal
- **WHEN** a clerk with `portal.provision` opens an organisation page
- **THEN** `available` is false and no "Create account" button is drawn

#### Scenario: The KVK deployment
- **GIVEN** `object_account_portal` is `mijn-kvk`, a published portal offering `nextcloud`
- **WHEN** the clerk posts an object and an address without `portal`
- **THEN** the account is made for `mijn-kvk`

#### Scenario: The client names its portal
- **GIVEN** a client whose portal is `mijn-commonground`, a published portal offering `nextcloud`
- **WHEN** the clerk's app asks availability with `portal=mijn-commonground`
- **THEN** `available` is true and `portal` is `mijn-commonground`, whatever `object_account_portal` says
- @e2e exclude covered by ObjectAccountControllerTest::testAvailabilityAsksForTheClientsPortal (phpunit)

## ADDED Requirements

### Requirement: The new account holder sets their own password from a mailed link (REQ-PIS-OBJ-005)

When `POST /api/accounts/for-object` creates a Nextcloud user, or finds one that never signed in,
Portaliq SHALL mail the address a Nextcloud set-password link that names the portal and its
sign-in address, and SHALL answer `503 mail_not_sent` when the mail does not leave. Staff SHALL
never see a password or the link.

#### Scenario: The contact sets a password and signs in
- **GIVEN** a clerk created an account for `j.bos@example.org` on `mijn-conduction`
- **WHEN** Jan opens the link in the mail and sets a password
- **THEN** he signs in to `mijn-conduction` with his address and that password and sees his client's tickets

#### Scenario: The mail does not leave
- **GIVEN** the mail server refuses the message
- **WHEN** the clerk creates the account
- **THEN** the answer is 503 `mail_not_sent` and the clerk's screen says the invitation was not sent

### Requirement: Staff see the account's state and send the link again (REQ-PIS-OBJ-006)

The availability answer for an object and address SHALL carry `state`: `none` without an account
on that portal, `invited` while its user never signed in, `active` after. `POST
/api/accounts/for-object/resend` SHALL mail a new link for an `invited` account, behind
`portal.provision` and held by Nextcloud's own rate limiter to ten an hour per clerk, and SHALL refuse an `active` one with
`already_active`.

#### Scenario: Send the invitation again
- **GIVEN** an account in state `invited`
- **WHEN** the clerk presses "Uitnodiging opnieuw sturen"
- **THEN** a new link is mailed and the old one stops working

#### Scenario: An active account
- **GIVEN** a contact who signed in once
- **WHEN** the clerk asks to send the link again
- **THEN** the answer is 400 `already_active` and nothing is mailed
- @e2e exclude covered by ObjectAccountControllerTest::testResendAnswersSentOrItsRefusal and ObjectAccountServiceTest::testResendMailsOnlyAnInvitedAccount (phpunit)

### Requirement: A Nextcloud user without portal access gets a page, not JSON (REQ-PIS-OBJ-007)

When a browser signs in through the `nextcloud` way in and the user has no account on that portal,
Portaliq SHALL show the portal's own sign-in page with the sentence "Je account heeft nog geen
toegang tot dit portaal. Vraag je contactpersoon bij {organisation} om toegang." ("Your account has
no access to this portal yet. Ask your contact at {organisation} for access."), naming the portal's
organisation. A request that asks for JSON SHALL keep the `no_portal_account` answer.

#### Scenario: Ruben's case of 18 Dec
- **GIVEN** a Nextcloud user without an account on `mijn-conduction`
- **WHEN** they sign in to `mijn-conduction` with their Nextcloud account in a browser
- **THEN** they see the sign-in page of `mijn-conduction` with the no-access sentence, not `{"error":"no_portal_account"}`

### Requirement: The record's own address is a verified address (REQ-PIS-OBJ-008)

An account made for a register object SHALL carry `verifiedEmail: true` only when the object itself
holds the account's address in its `email` field, because the operator's own record vouches for it
out of band. An address only typed into the ask SHALL leave the account unverified.

#### Scenario: A contact's account links to its client
- **GIVEN** a pipelinq contact whose `email` is `d.mulder@zuiddrecht.example` and whose `client` is a client
- **WHEN** the clerk creates an account for that contact with that address
- **THEN** the account's `verifiedEmail` is true, so the client link stamps the client claims at sign-in
- **AND** the contact sees that client's tickets on the portal

#### Scenario: A typed address
- **WHEN** the clerk creates an account with an address the object does not hold
- **THEN** the account's `verifiedEmail` is false
- @e2e exclude covered by ObjectAccountServiceTest::testATypedAddressStaysUnverified (phpunit)
