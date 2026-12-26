# portal-identity-space Specification

## Purpose
A citizen or a company is a portal identity before their first login, so a
case filed at the desk belongs to someone and is waiting under their name
when they log in. Requested by the dossiq competitor analysis, register
row Q1.14.

## Requirements

### Requirement: An account can be provisioned before any login (REQ-PIS-001)

`portalAccount.status` SHALL gain `pending`. `PortalAccountService::provision()`
SHALL create a `pending` account from an identity reference or a verified
email, SHALL return the existing account when one matches
`(identityType, identityRef, organisation)`, and SHALL refuse a call with
neither reference nor email. A `pending` account SHALL have no session and
SHALL be unreachable from the portal. Identity references SHALL be stored
through OpenRegister's formats.

#### Scenario: A clerk provisions a citizen at the desk
- **GIVEN** a staff user with the `portal.provision` action
- **WHEN** the clerk provisions a `client` for the organisation with a BSN
- **THEN** one `pending` `portalAccount` exists with `identityType = digid`, the reference stored through `BsnFormat`, and `provisionedBy` naming the clerk
- e2e: `tests/e2e/portal-identity-space.spec.ts`

#### Scenario: A pending account cannot be used
- **GIVEN** a `pending` account
- **WHEN** any portal request names its `subjectRef`
- **THEN** the response is 401 and nothing about the account is revealed
- @e2e exclude fail-closed session contract; covered by PHPUnit on `PortalSessionService` and the proxy controllers

### Requirement: First login matches the pending account (REQ-PIS-002)

The OIDC callback SHALL, before creating an account, match a `pending`
account on `(identityType, identityRef, organisation)` and activate it,
reusing its `subjectRef`. When no identity match exists and the envelope
carries a verified email, it SHALL match a `pending` account with that
email and `verifiedEmail = true`. Any other pending account SHALL stay
pending.

#### Scenario: The provisioned citizen logs in for the first time
- **GIVEN** a `pending` account for BSN X and a DigiD login yielding an envelope for BSN X
- **WHEN** the callback completes
- **THEN** that account is `active`, its `subjectRef` is the session's subject, and no second account exists
- @e2e exclude the broker round trip is stubbed; covered by PHPUnit on the callback matching with a stub envelope

#### Scenario: A different person does not inherit the account
- **GIVEN** a `pending` account for BSN X
- **WHEN** a login for BSN Y completes
- **THEN** a new account for Y exists and X's account stays `pending`
- @e2e exclude covered by the same PHPUnit suite

### Requirement: The owning app writes its claim through a typed event (REQ-PIS-003)

Portaliq SHALL handle `PortalAccountClaimRequestedEvent` by writing
`claims.<appId>.<claimName>` on the named account server-side, taking
`appId` from the dispatching app's context, and SHALL answer the result
slot. Client input SHALL never reach `claims` (contract rule). Portaliq
SHALL handle `PortalAccountProvisionRequestedEvent` by calling
`provision()` and answering the `subjectRef`.

#### Scenario: dossiq links a case's requester to the account
- **GIVEN** a `pending` account and a case whose requester it is
- **WHEN** dossiq dispatches the claim event with `linkedRequesterId`
- **THEN** the account carries `claims.dossiq.linkedRequesterId` and the result slot reads `ok`
- @e2e exclude cross-app typed event; covered by PHPUnit with a stub dispatcher

### Requirement: "My cases" lists what the claim scopes (REQ-PIS-004)

Portaliq SHALL render a "My cases" page for the `client` audience over the
collections the contributions mark `kind: cases`, each scoped by its
`scopeClaim`, so a case attached before the first login is listed on the
first login. The link page SHALL keep working and SHALL offer login
UNCONDITIONALLY, to every reader, whether or not the subject holds an
account.

The conditional version of this sentence, "offer login when the case's
subject has an account", is REFUSED and must not be restored. The page is
`#[PublicPage]` and its reader is whoever holds the link, which can be
forwarded. Varying the offer on whether a named person holds an account
tells that holder something about that person, and comparing two links
tells them which subjects have accounts. That is account enumeration, and
it is the same failure as a login form that says whether an email is
registered.

The unconditional offer costs nothing: a reader who has no account follows
it and is told how to get one, which is the same page they need anyway. The
scenario below is unchanged, because it only ever asked that a login link be
offered.

#### Scenario: The case filed at the desk is there on first login
- **GIVEN** a case attached to a `pending` account by claim, and that person's first login
- **WHEN** they open "My cases"
- **THEN** the case is listed
- e2e: `tests/e2e/portal-identity-space.spec.ts`

#### Scenario: The token still works
- **GIVEN** a case shared by token to the same person
- **WHEN** the token page is opened without a session
- **THEN** the case status renders as today and a login link is offered
- e2e: `tests/e2e/portal-identity-space.spec.ts`

### Requirement: A confirmed address joins the waiting account for it (REQ-PIS-006)

When a person follows the confirmation link Portaliq mailed to an e-mail address, Portaliq SHALL confirm the address as before. Portaliq SHALL join a waiting account only when all of these hold: the confirmation arrives with a bearer whose `subjectRef` is the confirming account's, whose organisation is the account's, and whose trust is `substantial` or higher; the confirming account is `active` and carries an identity reference. Portaliq SHALL then look for a `pending` account with that email (compared without regard to case), `verifiedEmail = true`, no identity reference, the same organisation and the same audience. When one exists and carries no claim the confirming account holds with another value, Portaliq SHALL add its claims to the account that confirmed the address and SHALL withdraw the pending account with a reason. Any other pending account SHALL stay pending. Portaliq SHALL record the join in the audit trail with the account that confirmed, the account withdrawn and the moment. A join that fails or is refused SHALL NOT undo the confirmation. A link that is unknown, expired or already used SHALL join nothing.

#### Scenario: A guardian confirms the invited address in her own session
- **GIVEN** a guardian whose sign-in carried no e-mail address, so she holds a new account without claims
- **AND** a `pending` account for the address the school invited her on, verified, for her audience, carrying `claims.learniq.guardianRef`
- **WHEN** she adds that address in the portal and follows the confirmation link while signed in at trust `substantial`
- **THEN** her own account carries `claims.learniq.guardianRef`, the pending account is `void`, and the audit trail holds one `portaliq.claim` row naming both
- @e2e exclude the confirmation secret travels by mail only; covered by PHPUnit `PortalSelfServiceServiceTest::testConfirmingTheInvitedAddressJoinsTheWaitingAccount` and checked live on a test instance

#### Scenario: A victim who opens an attacker's confirmation joins nothing
- **GIVEN** an attacker who added the victim's address to the attacker's own account, and a `pending` account for that address carrying the victim's claims
- **WHEN** the victim opens the confirmation link without a session, or in the victim's own session
- **THEN** the address is confirmed on the attacker's account, the pending account stays `pending`, the attacker's account gains no claim and no join is recorded
- @e2e exclude covered by PortalSelfServiceServiceTest::testAVictimOpeningAnAttackersConfirmationJoinsNothing (phpunit)

#### Scenario: A low-trust or foreign session joins nothing
- **GIVEN** the account holder's own session at trust `low`, or with no trust, or a session of the same subject in another organisation
- **WHEN** the confirmation link is followed in that session
- **THEN** the address is confirmed and the pending account stays `pending`
- @e2e exclude covered by PortalSelfServiceServiceTest::testTheJoinNeedsTheHoldersOwnSessionAtSubstantialTrust (phpunit)

#### Scenario: Another address joins nothing
- **GIVEN** a signed-in account and a `pending` account on a different address
- **WHEN** the person confirms her own address
- **THEN** her address is confirmed and the pending account stays `pending`
- @e2e exclude covered by PortalSelfServiceServiceTest::testAConfirmationJoinsOnlyAVerifiedEmailOnlyWaitingAccountInTheSameOrganisation and PortalAccountLookupTest::testPendingByVerifiedEmailSkipsAnAccountOnAnotherAddress (phpunit)

#### Scenario: The address matches whatever its case
- **GIVEN** a `pending` account for `ouder@example.org`
- **WHEN** the person adds and confirms `Ouder@Example.ORG` in her own session
- **THEN** the pending account is joined
- @e2e exclude covered by PortalSelfServiceServiceTest::testTheAddressIsMatchedWhateverItsCase (phpunit)

#### Scenario: A waiting account nobody may claim by address is left alone
- **GIVEN** a `pending` account on the confirmed address that is unverified, sits on an identity reference, belongs to another organisation or is for another audience
- **WHEN** the person follows the confirmation link in her own session
- **THEN** that account stays `pending` and no join is recorded
- @e2e exclude covered by PHPUnit `PortalSelfServiceServiceTest::testAConfirmationJoinsOnlyAVerifiedEmailOnlyWaitingAccountInTheSameOrganisation` and `::testAWaitingAccountOfAnotherAudienceIsNotJoined`

#### Scenario: A link that admits nobody joins nothing
- **GIVEN** a `pending` account for an address, and a confirmation link for that address that is expired, unknown or already used
- **WHEN** the link is followed
- **THEN** the answer is the one refusal every dead link gets and the pending account stays `pending`
- @e2e exclude covered by PortalSelfServiceServiceTest::testALinkThatAdmitsNobodyJoinsNothing (phpunit)

#### Scenario: A conflicting claim leaves the waiting account alone
- **GIVEN** an account with `claims.learniq.guardianRef = guardian-1`
- **AND** a `pending` account for the address with `claims.learniq.guardianRef = guardian-2`
- **WHEN** the person confirms that address in her own session
- **THEN** her account still reads `guardian-1` only, the pending account stays `pending` for its real holder, and the address is confirmed
- **AND** a pending account whose `guardianRef` equals the one she holds is joined, and its other claims arrive
- @e2e exclude covered by PortalSelfServiceServiceTest::testAConflictingClaimLeavesTheWaitingAccountAlone (phpunit)

### Requirement: The join at sign-in respects audience and held claims (REQ-PIS-010)

The join a sign-in with a verified address runs (REQ-PIS-005, portal-invitation-joins-the-signed-in-account) SHALL refuse a waiting account for another audience, and one that carries a claim the signed-in account holds with another value. Both stay `pending`.

#### Scenario: A sign-in of another audience joins nothing
- **GIVEN** a supplier account in the organisation and a `pending` parent account with the supplier's verified address
- **WHEN** the supplier signs in with that address
- **THEN** the parent account stays `pending` and the supplier gains no claim
- @e2e exclude covered by PortalAccountProvisionTest::testASignInOfAnotherAudienceJoinsNothing (phpunit)

#### Scenario: A sign-in with a conflicting claim joins nothing
- **GIVEN** a signed-in account with `claims.learniq.guardianRef = guardian-1` and a `pending` account with `guardian-2` on her verified address
- **WHEN** she signs in with that address
- **THEN** her account keeps `guardian-1` only and the pending account stays `pending`
- @e2e exclude covered by WaitingAccountJoinTest::testASignInWithAConflictingClaimJoinsNothing (phpunit)

### Requirement: A waiting account's invitation can be a code for a paper letter (REQ-PIS-009)

When `PortalAccountInvitationRequestedEvent` names the channel `letter`, Portaliq SHALL mint a code of twelve characters from an alphabet of 32 that leaves out `0`, `O`, `1` and `I`, SHALL store only its HMAC-SHA256 hash, keyed with a key derived from the instance's `secret`, with an expiry seven days ahead, SHALL answer the code in the event in three groups of four, and SHALL mail nothing. An instance without a secret SHALL issue and accept no code. The conditions of REQ-PIS-007 on the account and the dispatching app SHALL apply, except that the account needs no e-mail address: nothing is mailed. A waiting account SHALL have one live secret: minting a code SHALL end an earlier link, and minting a link SHALL end an earlier code. The redeem route of REQ-PIS-008 SHALL accept the code under the same conditions, answers and attempt limits as a link's secret, and SHALL ignore case, spaces and dashes in what was typed. The portal's site SHALL offer a signed-in person a labelled field for the code on "My account", SHALL show one sentence for a wrong, an expired and a used code, and SHALL read the account again after a right one. When a code's join brings the invited address onto an account without one, Portaliq SHALL write it with `verifiedEmail = false`.

#### Scenario: The stored code hash is keyed
- **GIVEN** a code issued on an instance with a secret
- **WHEN** the stored hash is compared with the plain SHA-256 of the code
- **THEN** they differ, and the code does not open the account under another instance secret
- @e2e exclude covered by PHPUnit `InvitationCodeTest::testTheStoredHashIsKeyedWithTheInstanceSecret` and `WaitingAccountInvitationTest::testTheCodeHashIsKeyedWithTheInstanceSecret`

#### Scenario: A code brings the address unverified
- **GIVEN** a guardian with no address of her own, and a waiting account with the address the school entered
- **WHEN** she types the code from the letter
- **THEN** her account carries that address with `verifiedEmail = false`; after a mailed link it would be `true`
- @e2e exclude covered by WaitingAccountInvitationTest::testACodeBringsTheAddressUnverifiedAndALinkVerified (phpunit)

#### Scenario: A guardian types the code from the school's letter
- **GIVEN** a `pending` account carrying `claims.learniq.guardianRef` and the hash of a code
- **AND** a guardian signed in at trust level substantial, on an account without claims
- **WHEN** she types the code on "My account", in lower case and without dashes
- **THEN** her own account carries `claims.learniq.guardianRef`, the pending account is `void`, the audit trail holds one `portaliq.claim` row, and the page reads her account again

#### Scenario: The code is printed by the app and never mailed
- **GIVEN** a `pending` account learniq provisioned
- **WHEN** learniq dispatches the event on the channel `letter`
- **THEN** the event answers `code` with the code in three groups of four, the account stores only its hash, and no mail leaves
- @e2e exclude covered by PHPUnit `PortalAccountInvitationListenerTest::testALetterGetsACodeAndNoMail` and `WaitingAccountInvitationTest::testACodeForALetterIsStoredAsAHashAndShownInGroups`

#### Scenario: Guessing a code locks the account
- **GIVEN** a signed-in account that typed five wrong codes inside an hour
- **WHEN** it types the right code, from any session
- **THEN** the answer is `429` and the pending account stays `pending`
- @e2e exclude covered by WaitingAccountInvitationTest::testFiveWrongSecretsLockTheAccountEvenForTheRightOne and PortalAccountClaimControllerTest::testALockedCallerIsToldToWait (phpunit)

#### Scenario: A wrong, an expired and a used code read the same
- **GIVEN** a signed-in guardian on "My account"
- **WHEN** she types a wrong code, an expired one, or one that was used
- **THEN** she reads one sentence, that the code is not right or no longer valid
- @e2e exclude covered by WaitingAccountInvitationTest::testAWrongCodeCountsAndFiveLockTheAccount and WaitingAccountInvitationTest::testACodeWorksOnceAndExpiresLikeALink and PortalAccountClaimControllerTest::testEveryDeadSecretGetsTheSameAnswer (phpunit) and tests/claim-invitation.spec.mjs 'a typed code has its own sentences, and shares the lock and trust sentences' (node)

#### Scenario: A new link ends the code
- **GIVEN** a `pending` account with a code
- **WHEN** the app asks for a mailed invitation for it
- **THEN** the code no longer works and the link does
- @e2e exclude covered by WaitingAccountInvitationTest::testThereIsOneLiveSecretALinkEndsACodeAndACodeEndsALink (phpunit)

### Requirement: The invitation fields are readable by administrators only (REQ-PIS-011)

The `portalAccount` fields `claimTokenHash`, `claimCodeHash`, `claimExpiresAt`, `claimAttempts` and `claimAttemptsSince` SHALL carry OpenRegister property authorization `read: [admin]`, `update: [admin]`. A signed-in Nextcloud user who is not an administrator SHALL read a `portalAccount` without them. Portaliq's own reads and writes, which bypass object authorization, SHALL still see them.

#### Scenario: An ordinary Nextcloud user reads an account
- **GIVEN** a `portalAccount` with an invitation code and attempt count
- **WHEN** a signed-in Nextcloud user outside the `admin` group reads it through the OpenRegister API
- **THEN** the answer has none of the five `claim*` fields
- @e2e exclude covered by PortaliqRegisterConfigTest::testTheInvitationClaimFieldsAreAdministratorsOnly (phpunit)

### Requirement: An app has Portaliq mail the invitation of a waiting account (REQ-PIS-007)

Portaliq SHALL handle `PortalAccountInvitationRequestedEvent` by minting a one-time secret for the named account and mailing it to that account's own email address, inside a link to the portal's site that carries the secret in the fragment. Portaliq SHALL store only the SHA-256 hash of the secret, with an expiry seven days after it was minted. Portaliq SHALL issue a secret only when the account is `pending`, has no identity reference, has an email address, and was provisioned by the dispatching app. Minting again SHALL replace the earlier secret. The event SHALL answer `sent`, `not_sent` or `refused` and SHALL NOT carry the secret.

#### Scenario: The school invites a guardian and she gets a mail
- **GIVEN** a `pending` account learniq provisioned for a guardian's address
- **WHEN** learniq dispatches `PortalAccountInvitationRequestedEvent` for it
- **THEN** one mail goes to that address with a link ending in `#claim=<secret>`, the account stores the hash and an expiry seven days ahead, and the event answers `sent`
- @e2e exclude the secret leaves by mail only; covered by PHPUnit `PortalAccountInvitationListenerTest::testTheSecretIsMailedToTheWaitingAccountsAddressAndNeverAnswered` and `WaitingAccountInvitationTest::testOnlyTheHashOfTheSecretIsStoredWithAWeekToUseIt`

#### Scenario: Another app cannot invite for the account
- **GIVEN** a `pending` account learniq provisioned
- **WHEN** another app dispatches the event for it
- **THEN** nothing is stored, nothing is mailed and the event answers `refused`
- @e2e exclude covered by PortalAccountInvitationListenerTest::testAnAccountThatMayNotBeInvitedIsRefusedAndNothingIsMailed and WaitingAccountInvitationTest::testOnlyTheAppThatProvisionedAWaitingAccountMayInviteForIt (phpunit)

#### Scenario: The secret never reaches the app
- **GIVEN** an invitation that was mailed
- **WHEN** the app reads the event's answer
- **THEN** it reads the result and the expiry, and no accessor returns the secret
- @e2e exclude covered by PortalAccountInvitationListenerTest::testTheSecretIsMailedToTheWaitingAccountsAddressAndNeverAnswered (phpunit)

### Requirement: A signed-in person redeems an invitation and the waiting account joins theirs (REQ-PIS-008)

Portaliq SHALL offer `POST /portal/api/identity/invitation/redeem` to a portal session at trust level `substantial` or higher. The session's own account SHALL be `active`, carry an identity reference and sit in the session's organisation; otherwise Portaliq SHALL answer `403 account_cannot_receive` before it looks at the secret, and SHALL spend and count nothing. When the secret's hash matches a `pending` account with no identity reference, in the session's organisation, for the same audience, whose expiry has not passed, Portaliq SHALL lock that account, read it again, and only then empty the hash, add its claims to the session's own account and withdraw it with a reason. When the pending account carries a claim the session's account holds with another value, Portaliq SHALL answer `409 invitation_conflict` and SHALL NOT spend the secret. A secret that is unknown, expired, already used, of another organisation or of another audience SHALL get one and the same refusal. Two redeems of one secret at the same moment SHALL join once. Portaliq SHALL count wrong secrets on the caller's account under a lock, SHALL refuse every secret from an account that offered five wrong ones inside an hour, and SHALL do the same for a session that offered five. A redeem that cannot finish SHALL answer `503 try_again` without logging the secret. Portaliq SHALL record each join in the audit trail with the account, the withdrawn account, the session and the moment.

#### Scenario: A guardian who signed in through the broker follows her invitation
- **GIVEN** a guardian whose sign-in carried no e-mail address, so she holds an account without claims
- **AND** a `pending` account carrying `claims.learniq.guardianRef` and the hash of her invitation's secret
- **WHEN** she follows the link, signs in, and the site hands the secret back
- **THEN** her own account carries `claims.learniq.guardianRef`, the pending account is `void`, and the audit trail holds one `portaliq.claim` row
- @e2e exclude the secret leaves by mail only; covered by PHPUnit `WaitingAccountInvitationTest::testTheSignedInPersonTakesOverTheWaitingAccount`, `tests/claim-invitation.spec.mjs`, and checked live on a test instance

#### Scenario: The link works once
- **GIVEN** an invitation that was redeemed
- **WHEN** anyone offers the same secret again
- **THEN** the answer is the refusal every dead secret gets, and no account changes
- @e2e exclude covered by PortalAccountActivationServiceTest::testTheLinkWorksOnce (phpunit)

#### Scenario: Wrong, expired and used cannot be told apart
- **GIVEN** a signed-in session at trust level substantial
- **WHEN** it offers a wrong secret, an expired one, and a used one
- **THEN** each answer is `403` with `invitation_not_valid`
- @e2e exclude covered by PHPUnit `WaitingAccountInvitationTest::testWrongExpiredAndUsedAreOneAnswer` and `PortalAccountClaimControllerTest::testEveryDeadSecretGetsTheSameAnswer`

#### Scenario: A session below substantial is refused before the secret is read
- **GIVEN** a portal session at trust level low
- **WHEN** it offers a valid secret
- **THEN** the answer is `403` with `trust_too_low` and the invitation is untouched
- @e2e exclude covered by PortalAccountClaimControllerTest::testASessionBelowSubstantialIsRefusedBeforeTheSecretIsLookedAt (phpunit)

#### Scenario: Two redeems of one secret join once
- **GIVEN** an invitation forwarded to two people who are both signed in
- **WHEN** both hand in the secret at the same moment, the second request running between the first one's read and its write
- **THEN** exactly one account receives the claims, the waiting account is withdrawn once, one join is recorded, and the other request gets the dead-secret refusal
- @e2e exclude covered by WaitingAccountInvitationTest::testTwoRedeemsOfOneSecretJoinExactlyOnce (phpunit)

#### Scenario: A conflicting claim is refused before the secret is spent
- **GIVEN** a signed-in account holding `claims.learniq.guardianRef = guardian-1`
- **AND** an invitation whose waiting account carries `guardianRef = guardian-2`
- **WHEN** she hands in that invitation's secret
- **THEN** the answer is `409 invitation_conflict`, her claims are unchanged, the waiting account stays `pending` with its hash, and nothing is counted or recorded
- @e2e exclude covered by WaitingAccountInvitationTest::testAConflictingClaimIsRefusedBeforeTheSecretIsSpent (phpunit)

#### Scenario: Another audience cannot take over the invitation
- **GIVEN** a supplier account in the same organisation and a parent's invitation
- **WHEN** the supplier hands in the parent's secret
- **THEN** the answer is the dead-secret refusal and the invitation is not spent
- @e2e exclude covered by WaitingAccountInvitationTest::testAnAccountOfAnotherAudienceCannotTakeOverTheInvitation (phpunit)

#### Scenario: An account that cannot receive is told so
- **GIVEN** a session whose own account is not active, has no identity reference, or sits in another organisation
- **WHEN** it hands in any secret, right or wrong
- **THEN** the answer is `403 account_cannot_receive`, nothing is spent or counted, and the site keeps the secret in the tab
- @e2e exclude covered by PHPUnit `WaitingAccountInvitationTest::testOnlyAnActiveAccountThatSignedInThroughAnIdentityProviderReceives`, `PortalAccountClaimControllerTest::testEachRefusalAboutTheCallerHasItsOwnAnswer` and `tests/claim-invitation.spec.mjs`

#### Scenario: Guessing locks the account
- **GIVEN** an account that offered five wrong secrets inside an hour
- **WHEN** it offers the right one, from any session
- **THEN** the answer is `429` and the invitation is untouched, and an hour after the first wrong secret the right one works
- **AND** wrong secrets sent in parallel each count
- @e2e exclude covered by PHPUnit `WaitingAccountInvitationTest::testFiveWrongSecretsLockTheAccountEvenForTheRightOne`, `::testTheAccountLockHoldsWithoutACache` and `::testTwoWrongSecretsAtOnceCountAsTwo`

#### Scenario: A failure does not log the secret
- **GIVEN** a redeem that fails below the controller
- **WHEN** the failure is handled
- **THEN** the answer is `503 try_again`, the log names the exception class only, and the secret parameter is marked sensitive
- @e2e exclude covered by PortalAccountClaimControllerTest::testAFailureIsLoggedWithoutTheSecret (phpunit)

#### Scenario: The site keeps the invitation through the sign-in
- **GIVEN** a visitor who opens the invitation link without a session
- **WHEN** the page loads
- **THEN** the secret is gone from the address bar, she is asked to sign in, and after the sign-in the site hands the secret back once

### Requirement: An invitation after a sign-in joins the account that signed in (REQ-PIS-005)

When a sign-in matches an account on `(identityType, identityRef, organisation)` and the broker says it verified an email address, Portaliq SHALL look for a `pending` account with that email, `verifiedEmail = true`, no identity reference and the same organisation. When one exists, Portaliq SHALL add its claims to the matched account, keeping every claim the matched account already holds, SHALL give the matched account that verified address when it has none of its own, and SHALL withdraw the pending account with a reason. Any other pending account SHALL stay pending. A failed write SHALL NOT block the sign-in.

#### Scenario: A guardian invited after her first sign-in sees her child
- **GIVEN** a guardian who signed in with DigiD before the school invited her
- **AND** a `pending` account for her verified address carrying `claims.learniq.guardianRef`
- **WHEN** she signs in again and the broker reports the same verified address
- **THEN** her own account carries `claims.learniq.guardianRef`, the pending account is `void`, and no second account is active
- @e2e exclude the broker round trip is stubbed; covered by PHPUnit `PortalAccountProvisionTest::testAnInvitationAfterASignInJoinsTheAccountThatSignedIn` and checked live with the DigiD stub

#### Scenario: The invited address becomes hers, and the portal stops asking for one
- **GIVEN** a guardian with no e-mail address on her account, who is asked for one on every page
- **AND** a `pending` account for the address the school invited her on, verified
- **WHEN** she signs in and the broker reports that address
- **THEN** her own account carries the address as verified, and she is no longer asked for one
- @e2e exclude the broker round trip is stubbed; covered by PHPUnit `PortalAccountProvisionTest::testTheJoinCarriesTheInvitedAddressSoThePortalStopsAskingForOne`

#### Scenario: An address of her own is kept
- **GIVEN** a signed-in account with its own e-mail address
- **AND** a `pending` account on a different, verified address
- **WHEN** she signs in and the broker reports that other address
- **THEN** her own address stays as it is and the claims still arrive
- @e2e exclude covered by WaitingAccountJoinTest::testAnAddressOfHerOwnIsKeptAndTheClaimsArrive (phpunit)

#### Scenario: An address nobody verified joins nothing
- **GIVEN** a signed-in account and a `pending` account whose address was not verified
- **WHEN** a sign-in reports that address as verified
- **THEN** both accounts stay as they were
- @e2e exclude covered by WaitingAccountJoinTest::testAnAddressNobodyVerifiedJoinsNothing (phpunit)

#### Scenario: A claim already held is kept
- **GIVEN** a signed-in account with `claims.learniq.guardianRef = guardian-1`
- **AND** a `pending` account for her verified address with `claims.learniq.guardianRef = guardian-2`
- **WHEN** she signs in with that verified address
- **THEN** her account still reads `guardian-1` and gains any claim it lacked

### Requirement: An invitation joins a person's own unbound account and gives it the invitation's audience (REQ-PIS-012)

When the session that redeems an invitation's mailed link (REQ-PIS-008) holds an account of another audience than the waiting account, Portaliq SHALL still join the waiting account into it when all of these hold: the waiting account's audience is on the organisation's allow-list (`unboundAudiences` in its presentation override, else `parent`; never `supplier`); the account's identity type is `digid` or `eidas` and it carries an identity reference; its `provisionedBy` is empty; it holds no claims; its audience is not `supplier`; the session's trust level is `substantial` or higher; and the join's other conditions hold with the waiting account's audience in place of the account's own. A code from a paper letter (REQ-PIS-009) SHALL NOT move an audience. The account SHALL take on the waiting account's audience in the same write that adds the claims. In every other case the refusal of another audience in REQ-PIS-008 SHALL stand, and nothing SHALL be spent. A join on a verified or confirmed address alone (REQ-PIS-005, REQ-PIS-006, REQ-PIS-010) SHALL NOT change an audience. When the account's audience moved, Portaliq SHALL record an `audience` row in the audit trail with the old and the new audience, and SHALL mail the waiting account's address that its invitation was accepted, with the date and who to contact; that mail SHALL carry no secret and no link. The redeem route SHALL then reissue the session for the audience read from the account, with that audience's role only, record the rotation before it revokes the old bearer, and answer the new bearer with the audience; the site SHALL store that bearer and read the session again.

#### Scenario: A guardian who signed in before she was invited accepts her invitation
- **GIVEN** a guardian whose first DigiD sign-in made an account with audience `client`, no claims and no `provisionedBy`
- **AND** a `pending` account with audience `parent` and `claims.learniq.guardianRef`, whose invitation was mailed to her
- **WHEN** she follows the link, signs in at trust level substantial, and the site hands the secret back
- **THEN** her own account has audience `parent` and carries `claims.learniq.guardianRef`, the pending account is `void`, the audit trail holds a `portaliq.audience` row (from `client` to `parent`) and a `portaliq.claim` row, the invited address gets a mail that the invitation was accepted, and the answer carries a bearer for the `parent` audience with the role `parent:read`
- @e2e exclude the secret leaves by mail only; covered by PHPUnit `WaitingAccountInvitationTest::testAPersonWhoSignedInBeforeSheWasInvitedTakesOnTheInvitationsAudience`, `PortalAccountClaimControllerTest::testAClaimThatMovedTheAudienceHandsBackABearerForIt`, `PortalSessionServiceTest::testASessionIsReissuedForTheAudienceItsAccountTookOn`, and `tests/claim-invitation.spec.mjs`

#### Scenario: Another identity, organisation or trust level takes on nothing
- **GIVEN** an invitation for a `parent` account
- **WHEN** its secret is handed in by a company identity, a company account, a session below substantial, an account that holds a claim or that an app or clerk provisioned, for an invitation already bound to another person's identity, for an invitation into the `supplier` audience, or for an invitation of another organisation
- **THEN** each answer is the refusal every dead secret gets, the secret is not spent, and the account's audience and claims do not change
- @e2e exclude covered by PHPUnit `WaitingAccountInvitationTest::testOnlyAPersonsOwnUnboundAccountTakesOnAnotherAudience`, `::testAnInvitationOfAnotherOrganisationMovesNoAudience` and `WaitingAccountJoinTest::testEachConditionOfTakingOnAnAudienceRefusesOnItsOwn`

#### Scenario: A code from a paper letter never moves an audience
- **GIVEN** an unbound `client` account and a `pending` `parent` account with a code for a letter
- **WHEN** the code is typed on "My account"
- **THEN** the answer is the refusal every dead secret gets, the code is not spent, and no notice is mailed
- @e2e exclude covered by WaitingAccountInvitationTest::testACodeFromALetterNeverMovesAnAudience (phpunit)

#### Scenario: The organisation decides which audiences an unbound account may take on
- **GIVEN** an organisation without `unboundAudiences`, and one that sets it to `participant`
- **WHEN** an unbound account redeems a link for a `participant` invitation and for a `parent` invitation
- **THEN** the first organisation lets only `parent` through, the second only `participant`, and `supplier` is never let through
- @e2e exclude covered by WaitingAccountInvitationTest::testTheAudiencesAnUnboundAccountMayTakeOnAreTheOrganisations (phpunit)

#### Scenario: The invited address hears that its invitation was accepted
- **GIVEN** an audience move on 9 October 2026
- **WHEN** the claim is done
- **THEN** the invited address gets a mail saying the invitation to the portal was accepted on 9 October 2026, and who to contact if that was not them; the mail has no link
- @e2e exclude mail only; covered by PHPUnit `PortalIdentityMailerTest::testTheInvitedAddressIsToldItsInvitationWasAccepted`

#### Scenario: An address alone never moves an audience
- **GIVEN** an unbound `client` account and a `pending` `parent` account on the same verified address
- **WHEN** the person signs in with that address
- **THEN** nothing joins and her account keeps audience `client`
- @e2e exclude covered by PHPUnit `WaitingAccountJoinTest::testAnAddressAloneNeverMovesAnAudience` and `::testOnlyTheRedeemOfASecretMovesTheAudience`

### Requirement: Staff can ask whether a citizen has a portal account

portaliq SHALL answer, for a signed-in Nextcloud user who is not a portal citizen, whether the citizen with a given
BSN has an active DigiD or eIDAS portal account, and the portal's name, and nothing else. It SHALL refuse the question
to a portal citizen's own session and to a caller who is not signed in.

#### Scenario: dossiq's Bereikbaar via

- **GIVEN** Sanne de Vries has an active DigiD portal account
- **WHEN** Pieter (a dossiq handler) opens her contact page
- **THEN** portaliq answers `{allowed: true, hasAccount: true, portalName: "Mijn Zuiddrecht"}`
- @e2e exclude covered by PortalAccountPresenceTest::testStaffSeeAnActiveAccount (phpunit)

#### Scenario: A citizen asks

- **WHEN** a portal citizen's own session asks about another BSN
- **THEN** the answer is `{allowed: false}`
- @e2e exclude covered by PortalAccountPresenceTest::testACitizenMayNotAsk (phpunit)

### Requirement: An existing account's audience wins over the sign-in route's

When a sign-in (the broker route or the OIDC route) finds an existing portal account for the
identity, the session MUST carry that account's stored audience, and the role `<audience>:read`,
whatever audience the provider preset or the organisation's claim map proposes. Only an account
created by that sign-in MUST take the proposed audience. An account whose stored audience is empty
MUST take the proposed one.

#### Scenario: An invited employer signs in with eHerkenning
- **GIVEN** an app invited Linda as `employer`, and her account holds identity type `eherkenning`
- **WHEN** she signs in through the broker, whose eHerkenning preset proposes `supplier`
- **THEN** her session's audience is `employer` and its role `employer:read`
- @e2e exclude server sign-in, covered by PHPUnit `BrokerLoginTest`, `SessionControllerTest` and `PortalAccountServiceTest`; the live proof is learniq's employer board check

#### Scenario: A first sign-in creates an account with the proposed audience
- **GIVEN** no account exists for an eHerkenning identity
- **WHEN** the person signs in
- **THEN** a new account with audience `supplier` is created and the session carries `supplier`
- @e2e exclude server sign-in, covered by PHPUnit `PortalAccountServiceTest`

### Requirement: The session names the company the person acts for

The session answer MUST carry `organisationName`: the first non-empty string
`claims.<appId>.organisationName` on the person's account, trimmed and cut at 200 characters, and ''
when there is none. It MUST NOT fall back to the portal's organisation slug.

#### Scenario: Linda's chip names her company
- **GIVEN** learniq wrote the claim `organisationName` "Jansen Installatietechniek BV" on Linda's account
- **WHEN** the site asks for the session
- **THEN** `organisationName` is "Jansen Installatietechniek BV"
- @e2e exclude session payload, covered by PHPUnit `SessionControllerTest::testIndexNamesTheCompanyFromAClaim`; the chip itself by `tests/resident-menu-badges.spec.mjs`

### Requirement: An app may provision an active account for a Nextcloud user

An app MAY dispatch `PortalAccountProvisionRequestedEvent` with `nextcloudUid` and `portal` to
provision an active portal account for the `nextcloud` sign-in mode. Portaliq MUST create it only
when the app id is known, the Nextcloud user exists, and `portal` is a published portal of the
given organisation that offers the `nextcloud` mode. The account MUST be `active`, its `subjectRef`
MUST be the user id, `provisionedBy` MUST be the dispatching app, and a given e-mail address MUST
be stored as unverified. A repeat for the same user, organisation and audience MUST answer the
existing account and write nothing. Portaliq MUST NOT change an existing account: an account under
that subjectRef in another organisation or audience, or a live account in the organisation holding
the same address under another subjectRef, MUST be refused as `conflict`; an account under that
subjectRef that is not active MUST be refused as `not_active`. No route MUST reach this path.

#### Scenario: A training participant gets an account
@e2e exclude PHPUnit through the real event and listener: tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php
- GIVEN the published portal `warmtepompacademie` of organisation `academie`, offering the `nextcloud` mode, and the Nextcloud user `training-deelnemer-151`
- WHEN learniq dispatches the event with that user id, the portal, audience `participant` and organisation `academie`
- THEN an active account with subjectRef `training-deelnemer-151` exists, and the event answers that subjectRef with status `active`

#### Scenario: The install runs again
- GIVEN that account exists
- WHEN the same event is dispatched again
- THEN nothing is written and the same subjectRef is answered
- @e2e exclude covered by NextcloudAccountProvisionerTest::testASecondCallWritesNothing (phpunit)

#### Scenario: Somebody else's account
- GIVEN an account with subjectRef `training-deelnemer-151` in organisation `gemeente-x`, or a waiting account in `academie` for the same address under a minted subjectRef
- WHEN the event is dispatched
- THEN it is refused as `conflict` and no account changes
- @e2e exclude covered by PortalContactAddressServiceTest::testSomebodyElsesAccountIsNeverTouched (phpunit)

#### Scenario: A portal without the mode
- GIVEN a portal that offers only `digid`
- WHEN the event names it
- THEN it is refused as `mode_not_offered`
- @e2e exclude covered by NextcloudAccountProvisionerTest::testTheUserAndThePortalAreChecked (phpunit)

### Requirement: A portal written earlier in the same request is read fresh before a refusal

The published-portal list is memoised for the request, and an occ command is one long request. Before the provisioner refuses an account as `unknown_portal` or `portal_mismatch` on the memoised list, it MUST read the published portals again and decide on that fresh read. An example-set load that creates or binds its portal and then gives its accounts MUST therefore give them in the same run.

#### Scenario: A portal created earlier in the same occ run
- GIVEN the memoised list was read before the portal existed
- WHEN an app asks for an account on that portal in the same request
- THEN the portal is read fresh and the account is provisioned
- @e2e exclude covered by NextcloudAccountProvisionerTest::testAPortalWrittenEarlierInTheRequestIsReadFresh (phpunit)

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
- @e2e exclude covered by ObjectAccountServiceTest::testAnExistingUserGetsNoPassword and ObjectAccountControllerTest::testAnExistingAccountNamesNoPassword (phpunit)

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
- @e2e exclude covered by ObjectAccountControllerTest::testWithoutTheRightNothingIsAsked (phpunit)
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
- @e2e exclude covered by ObjectAccountServiceTest::testTheConfiguredPortalMustBePublished (phpunit)

#### Scenario: The client names its portal
- **GIVEN** a client whose portal is `mijn-commonground`, a published portal offering `nextcloud`
- **WHEN** the clerk's app asks availability with `portal=mijn-commonground`
- **THEN** `available` is true and `portal` is `mijn-commonground`, whatever `object_account_portal` says
- @e2e exclude covered by ObjectAccountControllerTest::testAvailabilityAsksForTheClientsPortal (phpunit)
### Requirement: The session serves the company's claims (REQ-PIS-GL-001)

The session answer SHALL carry `organisationFacts`: the text and number claims of the first claim
namespace of the signed-in account that holds a non-empty `organisationName`, trimmed, at most 200
characters each, empty values and keys outside `[A-Za-z][A-Za-z0-9_]*` left out. Without such a
namespace it SHALL be empty. Claims of other namespaces SHALL NOT be served.

#### Scenario: A business account
- **GIVEN** an account with `claims.portaliq = {organisationName: "Bakkerij De Gouden Korst", kvkNumber: "90012345"}` and `claims.other = {secret: "x"}`
- **WHEN** the session is read
- **THEN** `organisationFacts` is `{organisationName: "Bakkerij De Gouden Korst", kvkNumber: "90012345"}`
- @e2e exclude covered by SessionControllerTest::testIndexServesTheCompanysClaims (phpunit)

#### Scenario: No company
- **GIVEN** an account without an `organisationName` claim
- **THEN** `organisationFacts` is empty
- @e2e exclude covered by SessionControllerTest::testIndexServesTheCompanysClaims (phpunit)

### Requirement: An account for a register object takes the portal's business audience (REQ-PIS-OBJ-003)

When the ask to `POST /api/accounts/for-object` names no `audience`, Portaliq SHALL give the
account the target portal's `authentication.registration.businessAudience`, and `supplier` when
the portal names none. An audience named in the ask SHALL win.

#### Scenario: The portal names a business audience
- **GIVEN** a portal `mijn-kvk` whose `authentication.registration.businessAudience` is `business`
- **WHEN** a clerk creates an account for an organisation object on it without naming an audience
- **THEN** the account's audience is `business`
- @e2e exclude covered by ObjectAccountServiceTest::testThePortalsBusinessAudienceIsTheDefault (phpunit)

#### Scenario: The portal names none
- **GIVEN** a portal without `authentication.registration.businessAudience`
- **WHEN** a clerk creates an account without naming an audience
- **THEN** the account's audience is `supplier`
- @e2e exclude covered by ObjectAccountServiceTest::testANewAccountCreatesTheUserAndWritesTheClaims (phpunit)

#### Scenario: The ask names an audience
- **GIVEN** a portal whose business audience is `business`
- **WHEN** the ask names `audience: "supplier"`
- **THEN** the account's audience is `supplier`
- @e2e exclude covered by ObjectAccountServiceTest::testTheAskedAudienceWins (phpunit)

### Requirement: An object account's claims can be composed (REQ-PIS-OBJ-004)

A `claimFields` entry of an account for a register object SHALL be one of: a dotted path, read as one scalar as
before; a text with `{path}` placeholders, each filled from the object, with whitespace collapsed and no separator
left where a part is empty, and no claim when every placeholder is empty; or a list field, a path with `*` or
`{ path, where?, join? }`, that reads the value after `*` from every item of the list, keeps the items whose fields
equal each `where` value, and joins the values with `join` (", " by default), with no claim when none is left.

#### Scenario: Groenwerk's card
- **GIVEN** Groenwerk Van Dijk & Zn. VOF with address Polderweg 5, 8021 PD Zwolle, activity 81301 Hoveniers and officers Gerrit van Dijk and Mila van Dijk as Vennoot
- **WHEN** a clerk creates its account with `address` `{address.streetName} {address.houseNumber}, {address.postcode} {address.place}`, `activity` `{activityCodes.0.code} {activityCodes.0.description}` and `partners` `{ path: officers.*.name, where: { role: Vennoot } }`
- **THEN** the account claims "Polderweg 5, 8021 PD Zwolle", "81301 Hoveniers" and "Gerrit van Dijk, Mila van Dijk"
- @e2e exclude covered by ObjectAccountFieldsComposedClaimsTest::testTheBoardsRowsAreComposed (phpunit)

#### Scenario: A sole trader has no partners
- **GIVEN** Bakkerij De Gouden Korst, an eenmanszaak whose one officer is Eigenaar
- **WHEN** its account is created with the same fields
- **THEN** it claims no partners
- @e2e exclude covered by ObjectAccountFieldsComposedClaimsTest::testWhatIsMissingLeavesNoClaim (phpunit)

### Requirement: A login keeps the time of the sign-in before it

Every sign-in that stamps `lastLoginAt` on an account (a broker login, the Nextcloud way in) SHALL
write the `lastLoginAt` it replaces as `previousLoginAt`. An account without an earlier sign-in gets
no `previousLoginAt`. The session SHALL serve the signed-in person's `previousLoginAt`, '' when there
is none or it is no time. A failed stamp never blocks the sign-in.

#### Scenario: The second sign-in names the first
- **GIVEN** Esther's account last signed in on 28 November 2026 at 19:12
- **WHEN** she signs in today
- **THEN** her account's `lastLoginAt` is now and its `previousLoginAt` is 28 November 2026 19:12
- **AND** the session answers `previousLoginAt` 28 November 2026 19:12
- @e2e exclude covered by PortalAccountServiceTest::testASignInKeepsTheTimeOfTheSignInBeforeIt and SessionControllerTest::testIndexServesTheSalutationAndThePreviousSignIn (phpunit)

#### Scenario: The first sign-in
- **GIVEN** an account that never signed in
- **WHEN** the person signs in
- **THEN** only `lastLoginAt` is written and the session answers `previousLoginAt` ''
- @e2e exclude covered by PortalAccountServiceTest::testASignInKeepsTheTimeOfTheSignInBeforeIt and SessionControllerTest::testIndexServesTheSalutationAndThePreviousSignIn (phpunit)

### Requirement: The session serves the person's salutation

A `portalAccount` MAY carry `salutation` (at most 100 characters), how a portal addresses the person
in its own language ("mevrouw Van Dam"), and `salutations`, the same per language code ("en": "Ms
Van Dam"). The session SHALL serve both for the signed-in person, trimmed, an empty value, a value
of digits only or a key that is no language code left out. Nothing of another account is served.

#### Scenario: Esther's salutation
- **GIVEN** Esther's account with salutation "mevrouw Van Dam" and salutations `{ "en": "Ms Van Dam" }`
- **WHEN** her site asks for the session
- **THEN** it answers salutation "mevrouw Van Dam" and salutations `{ "en": "Ms Van Dam" }`
- @e2e exclude covered by SessionControllerTest::testIndexServesTheSalutationAndThePreviousSignIn (phpunit)

#### Scenario: An account without one
- **GIVEN** an account without a salutation
- **THEN** the session answers salutation '' and salutations `{}`
- @e2e exclude covered by SessionControllerTest::testIndexServesTheSalutationAndThePreviousSignIn (phpunit)

### Requirement: An app may leave the organisation to the portal

An app that dispatches `PortalAccountProvisionRequestedEvent` with `nextcloudUid` and `portal` MAY
leave `organisation` empty. Portaliq MUST then use the organisation of the published portal with that
slug, read fresh before it refuses on the memoised portal list, and MUST provision the account under
the rules of "An app may provision an active account for a Nextcloud user". When no published portal
has the slug it MUST refuse as `unknown_portal`, and when that portal is bound to no organisation it
MUST refuse as `no_organisation`, writing nothing in both cases. An app that names the organisation
MUST be handled as before.

#### Scenario: A supplier contact gets an account on the supplier portal
@e2e exclude PHPUnit through the real event and listener: tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php::testWithoutAnOrganisationThePortalsIsTaken; no route reaches this path
- GIVEN the published portal `warmtepompacademie` of organisation `academie`, offering the `nextcloud` mode
- WHEN an app dispatches the event with a Nextcloud user id, that portal and no organisation
- THEN an active account in organisation `academie` is written and the event answers status `active`

#### Scenario: A portal that is unknown or bound to no organisation
- GIVEN no published portal with slug `elders`, and a published portal bound to no organisation
- WHEN an app dispatches the event naming either portal and no organisation
- THEN it is refused as `unknown_portal` and `no_organisation` respectively, and nothing is written
- @e2e exclude covered by NextcloudAccountProvisionerTest::testWithoutAnOrganisationAnUnboundPortalIsRefused (phpunit)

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
