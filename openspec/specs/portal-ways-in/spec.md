# portal-ways-in Specification

## Purpose
A person with no portal account can create one, accept an invitation, or follow
one case with its case number. Requested by the portaliq parity matrix rows
`id-self-registration-form`, `id-reference-link`, `id-invitation-accept` and
`sib-dossiq-q1-14`.

## Requirements

### Requirement: Every way in sends its secret by mail (REQ-IWI-001)

The portal SHALL send the one-time secret of a reference link, an invitation
and a registration activation to the address it belongs to, inside a link, and
SHALL NOT return that secret in any HTTP answer or write it to a log.

#### Scenario: A reference link arrives by mail
- **GIVEN** a resident who asks for a reference link for case Z-2026-0042 with their e-mail address
- **WHEN** the request is accepted
- **THEN** the answer says a mail was sent, and the link is only in the mail

### Requirement: You can create an account where the portal allows it (REQ-IWI-002)

The sign-in screen SHALL offer "Create an account" only when the portal's
registration policy is not off and the portal has an e-mail based sign-in. The
form SHALL pass the portal's challenge. Under the activation policy the account
SHALL become active when the mailed link is followed; under the approval policy
it SHALL wait for staff.

#### Scenario: Registration under activation
- **GIVEN** a portal with registration policy activation and an e-mail based sign-in
- **WHEN** a visitor fills in "Create an account" and follows the activation link from the mail
- **THEN** their account is active and the screen reads "Uw account is klaar. Log in met DigiD." (board CreateAccount, DigiD being the provider)

#### Scenario: Registration is off
- **GIVEN** a portal with registration policy off
- **WHEN** a visitor opens the sign-in screen
- **THEN** there is no "Create an account" door
- @e2e exclude covered by PortalWaysInResolverTest::testRegistrationOffNoRegistration (phpunit)

### Requirement: A case number and an e-mail address open one case (REQ-IWI-003)

The sign-in screen SHALL offer "Follow a case with its case number" when a case
type of the portal admits the reference kind. Following the mailed link SHALL
open that one case read only, for a short session that is never refreshed. The
session SHALL NOT read any other case and SHALL NOT write anything.

#### Scenario: A resident follows their case without an account
- **GIVEN** a case type admitting the reference kind and a case Z-2026-0042 for anna@example.nl
- **WHEN** Anna asks for a link on the sign-in screen and follows it from her mail
- **THEN** the portal shows the status and history of Z-2026-0042, with no way to change it

#### Scenario: The reference session cannot reach another case
- **GIVEN** a reference session for case Z-2026-0042
- **WHEN** the browser requests case Z-2026-0043 by id
- **THEN** the answer is not found
- @e2e exclude covered by PortalIdentityControllerTest::testAReferenceSessionCannotNameAnotherCase and PortalReferenceCaseServiceTest::testAReferenceSessionReadsItsOneCaseAndNoOther (phpunit)

#### Scenario: A link works once
- **GIVEN** a reference link that was already followed
- **WHEN** it is followed again
- **THEN** the screen reads "This link is no longer valid."
- @e2e exclude covered by tests/way-in-link-golden.spec.mjs 'a reference link: the case opened read only, or no longer valid' (node)

### Requirement: You can accept an invitation (REQ-IWI-004)

Following an invitation link SHALL show the portal's name and an accept button.
Accepting SHALL create the account for the invited address and SHALL tell the
person how to sign in next. An expired, used or revoked invitation SHALL say it
is no longer valid.

#### Scenario: An invited supplier accepts
- **GIVEN** an invitation mailed to piet@leverancier.nl
- **WHEN** Piet follows the link and chooses "Accept"
- **THEN** his account exists and the screen reads "Uw account is klaar. Log in met {provider}."

### Requirement: The sign-in screen shows only the doors that lead somewhere (REQ-IWI-005)

The sign-in screen SHALL show a way in only when the portal's configuration
allows it and the path after it works: registration needs an e-mail based
sign-in, the reference door needs a case type admitting the reference kind.

#### Scenario: No e-mail based sign-in, no registration
- **GIVEN** a portal whose only sign-in is DigiD and whose registration policy is approval
- **WHEN** a visitor opens the sign-in screen
- **THEN** there is no "Create an account" door
- @e2e exclude covered by PortalWaysInResolverTest::testNoEmailSignInNoRegistration (phpunit)

### Requirement: The sign-in page leads to Nextcloud's own password reset (REQ-PWR-001)

For a portal that offers the account route, the sign-in page SHALL show "Wachtwoord vergeten" leading to Nextcloud's lost-password flow, with a return address that brings the visitor back to the portal's account route. A portal that does not offer the account route MUST NOT show the link. Portaliq MUST NOT receive, store or check a password.

#### Scenario: A forgotten password
- **WHEN** a resident on a portal with the account route chooses "Wachtwoord vergeten"
- **THEN** Nextcloud's lost-password page opens
- **AND** after the reset and sign-in she lands back on the portal signed in

#### Scenario: A DigiD-only portal
- **WHEN** a portal offers only DigiD
- **THEN** the sign-in page shows no "Wachtwoord vergeten"
- @e2e exclude covered by ContentControllerTest::testADigidOnlyPortalIsServedNoLostPasswordAddress (phpunit)

### Requirement: A portal may let an existing e-mail account sign in with a one-time e-mail link (REQ-IWI-006)

A portal MAY declare the sign-in mode `email-link`. A portal that does not declare it MUST NOT offer or accept it. For the sign-in address of exactly one eligible account, portaliq MUST mail a link that is single use, expires after 15 minutes, and signs the person in at assurance `low` when its page's button is pressed, never on the GET. An eligible account MUST have identity type `email`, MUST be `active`, MUST belong to the portal's organisation, and MUST NOT hold an identity reference or claims set by DigiD, eHerkenning, eIDAS or another broker. Any other account, an unknown address and an address shared by more than one eligible account MUST get the same answer and no mail. A later broker login MUST NOT upgrade an `email` account in place.

#### Scenario: Tom asks for a link
- **GIVEN** Tom has an `email` portal account on the academy portal and the portal declares `email-link`
- **WHEN** he enters his address, opens the mailed link within 15 minutes in the same browser and presses "Inloggen"
- **THEN** he is signed in at assurance `low`, and the same link a second time answers that it was used
- @e2e exclude covered by EmailLinkControllerTest::testTomSignsInOnceAtLowAndABearerSentAlongIsNotReused and EmailLinkTokensTest::testALinkWorksOnceAndTheSecondOpenSaysUsed (phpunit)

#### Scenario: An account with a DigiD identity gets no link
- **GIVEN** an account created by a DigiD login whose contact address is anna@example.nl
- **WHEN** anna@example.nl is entered in the e-mail link form
- **THEN** the page answers the same sentence as for an unknown address and no mail is sent
- @e2e exclude covered by EmailLinkEligibilityTest::testADigidAccountWithTheAddressGetsNoLink and EmailLinkSenderTest::testAnUnknownAddressGetsNoMailAndNoLink (phpunit)

### Requirement: The e-mail link form reveals nothing about accounts (REQ-IWI-007)

The request endpoint MUST answer every accepted request with the same sentence ("Als dit adres bij ons bekend is, ontvangt u een link") and MUST do the same work for a known and an unknown address: it MUST queue one background job and answer, and the job MUST look the address up and mail or do nothing. The job MUST NOT keep the address after it has run.

#### Scenario: An unknown address
- **GIVEN** an address without an account
- **WHEN** it is entered
- **THEN** the page answers the same sentence as for a known address, one job is queued, and no mail is sent
- @e2e exclude asserted in PHPUnit on the request endpoint

### Requirement: The e-mail link form is rate limited per mailbox, per client and per portal (REQ-IWI-008)

Portaliq MUST count link requests per hash of the normalised address (lower case, trimmed), for known and unknown addresses alike, and MUST send no more than 3 links per address per hour; over the limit the answer MUST stay the same sentence and no mail is sent. The request endpoint MUST carry both `#[AnonRateLimit]` and `#[UserRateLimit]` at 20 per client per hour. Portaliq MUST cap outgoing link mails per portal per hour. The redeem endpoint MUST carry its own rate limit and `#[BruteForceProtection]`.

#### Scenario: A fourth request in an hour
- **GIVEN** three link requests for tom@example.nl in the last hour
- **WHEN** a fourth arrives from another client
- **THEN** the answer is the same sentence and no mail is sent
- @e2e exclude asserted in PHPUnit on the per-address counter

### Requirement: The e-mail link token is strong, stored as a hash and spent once (REQ-IWI-009)

The token MUST be at least 48 characters from `ISecureRandom` over lower case and digits, MUST be stored only as its SHA-256 with the account id, the requesting browser's cookie hash and the expiry, and MUST be compared with `hash_equals`. The spend MUST be one conditional step (lock, read again, spend), so two simultaneous opens give one session. A new link MUST void every unspent earlier link of the same account. A link of an account that is no longer `active` MUST NOT sign in, checked at redeem. The token MUST ride in the link's fragment, never in the path or query.

#### Scenario: Two opens at the same moment
- **GIVEN** one unspent link
- **WHEN** two redeems of it arrive at the same moment
- **THEN** one session is minted and the other answers that the link was used
- @e2e exclude asserted in PHPUnit on the token service

#### Scenario: A newer link voids the older one
- **GIVEN** Tom asked for a link and then asked again
- **WHEN** he opens the first link
- **THEN** it answers that the link is no longer valid
- @e2e exclude covered by EmailLinkTokensTest::testANewerLinkVoidsTheOlderOne (phpunit)

### Requirement: A link opened in another browser asks for the address first (REQ-IWI-010)

The request MUST set a short-lived `HttpOnly`, `SameSite=Strict` cookie whose hash is stored with the token. Opened in that browser, the link page MUST show one button "Inloggen". Opened in a browser without that cookie, the page MUST ask the person to type the address the link was sent to before the button works; a wrong address MUST spend nothing and MUST count towards the brute-force limit. The button's POST MUST carry a value the page itself fetched. The page MUST name the portal and the masked address of the account it signs in to.

#### Scenario: A mail scanner opens the link
- **GIVEN** a link opened by a scanner in a sandbox browser without the request cookie
- **WHEN** the scanner presses the button without typing the address
- **THEN** the link is not spent and no session is minted
- @e2e exclude asserted in PHPUnit on the redeem endpoint

### Requirement: An e-mail link session is a fresh low session that cannot raise itself (REQ-IWI-011)

The redeem MUST mint a fresh session with a fresh `jti` through `PortalSessionService`, MUST NOT reuse or upgrade a bearer sent with it, and MUST record the method `email-link` and trust `low`; a refresh MUST NOT raise the trust. The session MUST follow the idle window, warning and absolute cap of REQ-SIS-001 to REQ-SIS-004, MUST NOT take part in silent sign-in and MUST get no `logoutUrl`. In such a session the account's sign-in address MUST NOT be changed, and a contact address added in it MUST NOT be used to sign in. Changing the sign-in address MUST need staff or a session at `substantial` or higher and MUST mail the old address.

#### Scenario: A stolen link does not become a lasting account
- **GIVEN** an `email-link` session on Tom's account
- **WHEN** it adds and confirms another address and makes it preferred
- **THEN** the sign-in address is still Tom's and links still go only to Tom's address
- @e2e exclude asserted in PHPUnit on self-service in an email-link session

#### Scenario: A bearer sent with the redeem is not upgraded
- **GIVEN** a browser holding a session of another account
- **WHEN** it redeems an e-mail link
- **THEN** a new session with a new `jti` is minted for the link's account and the old bearer is not reused
- @e2e exclude asserted in PHPUnit on the redeem endpoint

### Requirement: The e-mail link never reaches a log, an answer or the traffic store (REQ-IWI-012)

No log line, audit entry, error, HTTP answer or traffic event MUST carry the token, the link or the full address. The link page MUST remove the fragment with `history.replaceState` before any other script reads the location, the traffic ingest MUST drop the fragment of every `pageLocation`, and session recording MUST NOT capture the link page. Requests, mails, sign-ins and refusals MUST be logged by account id and address hash, and every sign-in MUST be an audit trail entry with the account, the method and the moment. After each sign-in the account's address MUST get a short notice that it was used.

#### Scenario: The traffic event keeps no fragment
- **GIVEN** a portal that measures traffic
- **WHEN** a visitor opens an e-mail link
- **THEN** the stored page view carries the page path without the fragment
- @e2e exclude covered by TrafficEventValidatorTest::testTheStoredPageLocationKeepsNoFragment (phpunit)

### Requirement: Staff can revoke an account's e-mail links and sessions (REQ-IWI-013)

Staff MUST be able to revoke every unspent e-mail link and every live session of one portal account, without revoking the rest of the organisation.

#### Scenario: Staff revoke a participant's access
- **GIVEN** a participant with an unspent link and a live session
- **WHEN** staff revoke the account's links and sessions
- **THEN** the link answers that it is no longer valid and the bearer answers 401
- @e2e exclude asserted in PHPUnit on the revoke endpoint

### Requirement: An e-mail link does not open registration (REQ-IWI-014)

The mode `email-link` MUST NOT count as the e-mail based sign-in that REQ-IWI-002 and REQ-IWI-005 look for, so declaring it MUST NOT show "Create an account".

#### Scenario: A portal with only the e-mail link and registration on
- **GIVEN** a portal declaring `email-link`, registration policy activation and no other e-mail based sign-in
- **WHEN** a visitor opens the sign-in screen
- **THEN** there is no "Create an account" door
- @e2e exclude covered by tests/email-link-signin.spec.mjs 'the e-mail link card is offered only when the auth edge says so, and opens no registration' (node)

### Requirement: A resident sees where they are signed in and signs a device out (REQ-IWI-015)

A session MUST record the device it was signed in on as kind (phone, tablet or computer),
system and browser, read from the User-Agent when it is minted; nothing else of the header is
kept. A signed-in person MUST be able to list their own live sessions (not revoked, not
expired), the current one first and marked, each with its device, when it was last used and
when it signed in; a session that came in by an e-mail link MUST say so ('ingelogd via de link
van 24 november'), and when the current one did, the card MUST say how the link works (no
password, valid 15 minutes, once). They MUST be able to sign out one of those sessions and to sign out
everywhere, the current session included and revoked last. Only sessions whose subject and
tenant are the caller's MUST ever be listed or revoked; an id that is not one of them MUST
answer 404. Every revocation MUST be recorded as `logout`. My details MUST show these devices
under 'Inloggen en veiligheid' with 'Uitloggen' per other device and 'Overal uitloggen', which
also signs the current browser out.

#### Scenario: board zuidwaard/PtAccount, Wilma's phone and laptop

- GIVEN Wilma signed in to Mijn Zuidwaard on an Android phone and on a laptop with Firefox
- WHEN Wilma opens Mijn gegevens on the phone
- THEN 'Inloggen en veiligheid' lists 'Telefoon, Android' marked 'Dit apparaat' and
  'Computer, Firefox' with 'Uitloggen'
- AND choosing 'Uitloggen' ends the laptop's session, and the laptop is signed out at its next
  request
- @e2e exclude partly covered by tests/sign-in-devices.spec.mjs 'the board names: a phone by its system, a computer and a tablet by their browser' and 'the portal API reads the devices and signs one or all out with the bearer' (node); the laptop failing its next request is not driven by either

#### Scenario: an id of someone else

- GIVEN the id of another resident's session
- WHEN Wilma sends `DELETE /portal/api/session/devices/{id}` with it
- THEN the answer is 404 and the session stays live
- @e2e exclude covered by SessionDevicesControllerTest::testAnIdThatIsNotTheCallersIsNotFound (phpunit)

#### Scenario: sign out everywhere

- WHEN Wilma chooses 'Overal uitloggen'
- THEN every live session of Wilma's is revoked, this one last, and the portal signs Wilma out
- @e2e exclude covered by SessionDevicesControllerTest::testSignOutOneAndEverywhere (phpunit)

### Requirement: A client resets the password from the portal's own sign-in page

A portal whose account way in asks for its fields in the page SHALL offer its own reset:
`POST /portal/api/identity/password-reset` SHALL take an address, answer `{sent: true}` for every
well-formed address whether or not it has an account, and queue one job that mails Nextcloud's
set-password link to the address's holder when that holder has an invited or active account in the
portal's organisation. It SHALL NOT mail anyone else, SHALL answer 404 `mode_not_offered` on a portal
without the `nextcloud` mode and 400 `invalid_email` for a malformed address, and SHALL be rate
limited per client. The sign-in form's "Vergeten?" SHALL lead to this reset, never to Nextcloud's
lost-password or login page.

#### Scenario: A holder asks for a reset
- GIVEN an active account `fenna@example.org` on portal `mijn-conduction`
- WHEN `fenna@example.org` is posted to the reset from that portal
- THEN the answer is `{sent: true}` and one job is queued
- AND the job mails Fenna a fresh set-password link that names the portal

#### Scenario: An unknown address
- WHEN an address without an account on the portal is posted
- THEN the answer is the same `{sent: true}` and no mail leaves

#### Scenario: A portal without accounts
- GIVEN a portal that does not offer the `nextcloud` mode
- WHEN an address is posted
- THEN the answer is 404 `mode_not_offered` and nothing is queued
- @e2e exclude covered by PasswordResetControllerTest::testAPortalWithoutAccountsAnswersNotFound (phpunit)
