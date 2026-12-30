# portal-nextcloud-account-login Specification

## Purpose
A person who already has an account on the Nextcloud instance signs in to a
portal with it, without a second password. Nextcloud checks the password; the
portal only turns that Nextcloud session into a portal session. Written after
the fact (7 Oct 2026) for parity row `sig-nextcloud-login`. It describes the
code on development: `lib/Controller/SessionController.php` `nextcloud()`
(route `session#nextcloud`, `GET /portal/api/session/nextcloud` in
`appinfo/routes.php`) and `src/site/lib/authApi.js` `signInRoutes()`, which
draws the "Inloggen met uw account" choice (board PtSignInDemo). Which sign-in choices a portal
draws at all is `portaliq-cms` "A portal MUST offer only the sign-in routes it
declares".

## Requirements

### Requirement: The portal offers the Nextcloud way in only when it declares it (REQ-NCL-001)

The site SHALL draw "Inloggen met uw account", pointing at
`/portal/api/session/nextcloud` with the portal slug, only when the portal's
`authentication.modes` includes `nextcloud`. The endpoint SHALL refuse a portal
that does not declare the mode with 404 `mode_not_offered`, the same status as an
unknown portal (404 `portal_not_found`), so a visitor who types the address
cannot enter through it and cannot tell the two refusals apart by status.

#### Scenario: A portal without the mode
- **GIVEN** a portal whose `authentication.modes` is `["oidc"]`
- **WHEN** a signed-in Nextcloud user opens `/portal/api/session/nextcloud?portal=<slug>`
- **THEN** the answer is 404 `mode_not_offered` and no portal session is issued
- @e2e exclude covered by SessionControllerTest::testNextcloudSignInRefusesAPortalThatDoesNotOfferTheMode (phpunit)

#### Scenario: The button follows the declaration
- **GIVEN** a portal whose `authentication.modes` includes `nextcloud`
- **WHEN** the site renders its sign-in menu
- **THEN** it shows "Inloggen met uw account" linking to the Nextcloud sign-in route
- @e2e exclude covered in part by tests/site-auth.spec.mjs 'nextcloud routes to the nextcloud edge, not to OIDC' (node, run by check:specs: a portal whose modes include `nextcloud` gets the route labelled "Inloggen met uw account" that points at the session/nextcloud edge); no test renders the menu and reads the link

### Requirement: Nextcloud checks the password, never the portal (REQ-NCL-002)

The endpoint SHALL NOT be a public page and SHALL read only the caller's current
Nextcloud session. A caller without one SHALL be redirected (302) to Nextcloud's
own login form with `redirect_url` set to this request, and SHALL come back to
the endpoint after signing in.

#### Scenario: Not yet signed in to Nextcloud
- **GIVEN** a visitor with no Nextcloud session
- **WHEN** they choose "Inloggen met uw account"
- **THEN** they are sent to Nextcloud's login form, and after signing in they return to the endpoint
- @e2e exclude covered in part by tests/Unit/Service/Identity/NextcloudSignInTest.php::testLoginRedirectSendsTheVisitorToTheLoginFormAndBack (phpunit: the visitor gets a 302 to `core.login.showLoginForm` carrying the return address); the return to the endpoint after signing in is Nextcloud's own and is not run here

### Requirement: Only an existing, active portal account gets a session (REQ-NCL-003)

The endpoint SHALL look up the `portalAccount` whose `subjectRef` is the
Nextcloud user id. It SHALL NOT create one, with one exception: when none exists
and the portal declares `authentication.registration.residentGroup` and the user
is a member of that Nextcloud group, it SHALL write the account through the
provisioner of `an-app-provisions-a-nextcloud-account` (app id `portaliq`): active,
`subjectRef` the user id, the portal's organisation, the audience
`authentication.registration.residentAudience` or `citizen` when none is
declared, the user's e-mail address stored as unverified. A refusal by the
provisioner (an account in the organisation holding the same address, a portal
without an organisation) SHALL leave the user without an account. A missing or
non-active account SHALL answer 403 `no_portal_account`. For an active account it
SHALL issue a portal session with the account's audience (default `client`), its
organisation, the role `<audience>:read` and trust `low`, never higher, so a
portal that gates content on DigiD-level trust is not opened by a Nextcloud
password. When no session can be issued it SHALL answer 503 `not_configured`.

#### Scenario: A Nextcloud user without a portal account
@e2e exclude PHPUnit through the real controller: tests/Unit/Controller/SessionControllerTest.php and tests/Unit/Service/Identity/NextcloudAccountRegistrationTest.php
- **GIVEN** a Nextcloud user with no `portalAccount` for their user id, outside any resident group the portal declares
- **WHEN** they sign in through the Nextcloud way in
- **THEN** the answer is 403 `no_portal_account` and no account is written

#### Scenario: A resident signs in for the first time
@e2e exclude PHPUnit through the real controller and provisioner: tests/Unit/Service/Identity/NextcloudAccountRegistrationTest.php; the live round trip needs a tenant with the registration app and a mail server
- **GIVEN** a portal declaring `nextcloud` and `registration.residentGroup: inwoners`, and a Nextcloud user `sanne` in group `inwoners` without a portal account
- **WHEN** `sanne` signs in through the Nextcloud way in
- **THEN** an active account with `subjectRef` `sanne`, audience `citizen` and the portal's organisation is written
- **AND** the session has audience `citizen`, role `citizen:read` and trust `low`

#### Scenario: Somebody else holds the address
- **GIVEN** a resident whose e-mail address a waiting account in the portal's organisation already holds under another subjectRef
- **WHEN** they sign in through the Nextcloud way in
- **THEN** the answer is 403 `no_portal_account` and nothing is written
- @e2e exclude covered by NextcloudAccountRegistrationTest::testAnAddressAnotherAccountHoldsIsNotTakenOver (phpunit)

#### Scenario: The session's trust stays low
- **GIVEN** an active portal account for the Nextcloud user
- **WHEN** the session is issued
- **THEN** its trust is `low`, so content with `minTrust: substantial` stays closed
- @e2e exclude covered in part by tests/Unit/Service/Identity/NextcloudSignInTest.php::testSessionIssuesALowTrustNextcloudSessionAndStampsTheLogin (phpunit: the session is issued with trust `low`); that content with `minTrust: substantial` then stays closed is the trust gate's rule and is not asserted by this test

### Requirement: The bearer travels in the fragment (REQ-NCL-004)

On success the endpoint SHALL redirect (302) to `returnTo`, or to
`/apps/portaliq/site?portal=<slug>` when none is given, with the bearer in the
URL fragment (`#token=`), so it is never sent to a server or written to a log.

#### Scenario: Back on the portal, signed in
- **GIVEN** an active portal account and a portal declaring `nextcloud`
- **WHEN** the user completes the Nextcloud way in without `returnTo`
- **THEN** the browser lands on `/apps/portaliq/site?portal=<slug>#token=<bearer>`
- @e2e exclude covered by SessionControllerTest::testNextcloudSignInWithoutAReturnAddressLandsOnThePortalsSite (phpunit)

### Requirement: The sign-in page leads to Nextcloud's own registration (REQ-NCL-005)

For a portal that offers the `nextcloud` mode and declares
`authentication.registration.residentGroup`, the site config SHALL carry
`registerUrl`, the address of the Nextcloud registration app's e-mail form, when
that app is enabled and its `registered_user_group` setting names exactly the
declared group. Otherwise `registerUrl` SHALL be `''`. The address SHALL be built
on the server from the route name and SHALL NOT be taken from the request. The
sign-in page SHALL show "Account aanmaken" on the account route's card only when
`registerUrl` is set, also while one-click demo cards are shown beside it. A portal
whose only e-mail way in is the e-mail link SHALL NOT get the link (REQ-IWI-014).
Portaliq SHALL NOT receive, store or check a password.

#### Scenario: A portal with residents
@e2e exclude PHPUnit and node: tests/Unit/Controller/ContentControllerTest.php and tests/nextcloud-registration-link.spec.mjs; the click-through needs a tenant with the registration app
- **GIVEN** a portal declaring `nextcloud` and `registration.residentGroup: inwoners`, and the registration app enabled with `registered_user_group` `inwoners`
- **WHEN** a visitor opens the sign-in page
- **THEN** the account route's card shows "Account aanmaken" leading to the registration app's form

#### Scenario: On a demo
@e2e exclude Node: tests/nextcloud-registration-link.spec.mjs
- **GIVEN** the same portal with the one-click demo switched on
- **WHEN** the sign-in routes are built
- **THEN** the account route still carries the registration address and leads to the account sign-in, and the demo cards follow it

#### Scenario: The registration app fills another group, or is off
- **GIVEN** the registration app is disabled, or puts new users in `none` or another group
- **WHEN** the site config is served
- **THEN** `registerUrl` is `''` and no link is drawn
- @e2e exclude covered by NextcloudAccountRegistrationTest::testTheDoorStaysShutWhenItWouldLeadNowhere (phpunit)

#### Scenario: An e-mail link portal
- **GIVEN** a portal whose modes are `["email-link"]` and that names a resident group
- **WHEN** the site config is served
- **THEN** `registerUrl` is `''` and the sign-in page shows no "Account aanmaken"
- @e2e exclude covered by tests/nextcloud-registration-link.spec.mjs 'an e-mail link portal never draws the link, whatever the config says' (node)

### Requirement: A resident who opens the workplace is sent back to their portal (REQ-NCL-006)

When a signed-in Nextcloud user who is a member of the resident group of a
published portal opens portaliq's app page, portaliq SHALL redirect (302) to that
portal's account route (`/portal/api/session/nextcloud?portal=<slug>`), built from
the route name and the portal's slug. An administrator, and every user outside
all resident groups, SHALL get the app page as before.

#### Scenario: Back from activation
@e2e exclude PHPUnit through the real controller: tests/Unit/Service/Identity/NextcloudAccountRegistrationTest.php; the live hop from the registration app needs the tenant's `defaultapp` setting
- **GIVEN** the resident `sanne` in group `inwoners` of portal `gemeente`
- **WHEN** she opens portaliq's app page
- **THEN** she is redirected to `/portal/api/session/nextcloud?portal=gemeente`

#### Scenario: Staff keep the app
- **GIVEN** a clerk outside every resident group, or an administrator who is also in `inwoners`
- **WHEN** they open portaliq's app page
- **THEN** the app page renders
- @e2e exclude covered by NextcloudAccountRegistrationTest::testStaffAndAdministratorsKeepTheApp (phpunit)

### Requirement: A resident's Nextcloud start page is the portal (REQ-NCL-007)

When a user is added to a Nextcloud group that a published portal offering the
`nextcloud` mode names as `authentication.registration.residentGroup`, portaliq
SHALL set that user's preference `core`/`defaultapp` to `portaliq`, so
Nextcloud's default page, where the registration app sends a new user, is
portaliq's app page and REQ-NCL-006 sends the resident on to their portal. It
SHALL NOT change a preference the user already has, and SHALL NOT touch an
administrator. When the user is removed from such a group, portaliq SHALL delete
the preference only when it is still `portaliq` and the user is a member of no
portal's resident group. A failure to read the portals SHALL be logged and SHALL
NOT stop the membership change.

#### Scenario: Back from registration
@e2e exclude PHPUnit: tests/Unit/Listener/ResidentLandingListenerTest.php; the live hop needs the tenant with the registration app and a mail server
- **GIVEN** portal `zuiddrecht` offers `nextcloud` and names `inwoners`, and the registration app puts new users in `inwoners`
- **WHEN** the registration app adds the new user `sanne` to `inwoners`
- **THEN** `sanne`'s `core`/`defaultapp` is `portaliq`

#### Scenario: Staff and own choices are left alone
- **GIVEN** a user added to a group no portal names, an administrator added to `inwoners`, and a resident who chose `files` as start page
- **WHEN** the memberships are added
- **THEN** no preference is written or changed
- @e2e exclude covered by ResidentLandingListenerTest::testAnotherGroupAnAdministratorOrAnOwnChoiceIsLeftAlone (phpunit)

#### Scenario: Leaving the resident group
- **GIVEN** `sanne` starts on `portaliq` and `linda` chose `files`
- **WHEN** both leave `inwoners`
- **THEN** `sanne`'s preference is gone and `linda`'s is still `files`
- @e2e exclude covered by ResidentLandingListenerTest::testLeavingTheResidentGroupTakesOnlyOurStartPageBack (phpunit)

### Requirement: A portal may name a business group with its own audience (REQ-NCL-008)

A portal offering the `nextcloud` mode MAY name
`authentication.registration.businessGroup`, the Nextcloud group whose members
act for a company, and `authentication.registration.businessAudience`, the
audience their accounts get (empty means `supplier`). Portaliq SHALL treat a
member of the business group as it treats a member of the resident group, with
the business audience: a first portal account on sign-in through the account
route (REQ-NCL-003), the way back from the workplace (REQ-NCL-006) and the start
page on joining the group (REQ-NCL-007). The business group SHALL NOT open the
"Create an account" link (REQ-NCL-005), which follows the resident group only. A
group named as both SHALL count as the resident group. A portal without the
`nextcloud` mode SHALL have no business group, whatever it names. No code SHALL
name the group: it is configuration.

#### Scenario: A business contact signs in for the first time
@e2e exclude PHPUnit: tests/Unit/Service/Identity/NextcloudAccountRegistrationTest.php; the live sign-in needs the tenant with the set installed
- **GIVEN** a portal offering `nextcloud` that names `inwoners` and `ondernemers`, and a Nextcloud user `karin` in `ondernemers` without a portal account
- **WHEN** `karin` signs in through the account route
- **THEN** an active portal account with audience `supplier` is written for `karin` and a session with that audience is issued
- **AND** on a portal that names no business group, `karin` is refused and nothing is written

#### Scenario: A business contact on the workplace
- **GIVEN** `karin` is in `ondernemers`, which a published portal names as its business group
- **WHEN** `karin` opens portaliq's app page
- **THEN** she is sent to that portal's account route
- @e2e exclude covered by NextcloudAccountRegistrationTest::testABusinessContactOnTheWorkplaceIsSentBackToTheirPortal (phpunit)

#### Scenario: Joining and leaving the business group
- **GIVEN** portal `zuiddrecht` offers `nextcloud` and names `ondernemers` as its business group
- **WHEN** `karin` is added to `ondernemers`, and later removed
- **THEN** her `core`/`defaultapp` is `portaliq`, and after the removal it is gone unless she is still in a group a portal names
- @e2e exclude covered by ResidentLandingListenerTest::testABusinessContactStartsOnPortaliqAndLeavesItWithTheGroup and ResidentLandingListenerTest::testABusinessContactInBothGroupsKeepsPortaliqAfterLeavingOne (phpunit)

#### Scenario: The business group opens no registration link
- **GIVEN** the registration app puts new users in `ondernemers`, the portal's business group
- **WHEN** the sign-in page is built
- **THEN** there is no "Create an account" link
- @e2e exclude covered by NextcloudAccountRegistrationTest::testTheBusinessGroupOpensNoRegistrationLink (phpunit)

### Requirement: An operator provisions a client's account before the first sign-in (REQ-NCL-009)

The system SHALL offer `occ portaliq:account:provision <portal> <uid>` (options `--audience`, default `client`, `--email`, `--verified-email`). It SHALL write the account through the Nextcloud account provisioner: active, `subjectRef` the user id, the portal's organisation, `provisionedBy` `occ`. A repeat SHALL change nothing and exit 0; a refusal SHALL exit 1 with a sentence that names it.

#### Scenario: An operator provisions a client with an address they checked
@e2e exclude occ command, no browser: PHPUnit tests/Unit/Command/AccountProvisionTest.php and tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php
- **GIVEN** the published portal `mijn-conduction` offers the `nextcloud` mode and Nextcloud user `fatima.elidrissi` has no portal account
- **WHEN** the operator runs `occ portaliq:account:provision mijn-conduction fatima.elidrissi --email f.elidrissi@zuiddrecht.example --verified-email`
- **THEN** an active `client` account exists with `subjectRef` `fatima.elidrissi`, the portal's organisation and that address verified
- **AND** her next sign-in through the Nextcloud way in gets a session

### Requirement: Only the operator's word makes an address verified (REQ-NCL-010)

The command SHALL store the address verified only with `--verified-email`, and SHALL refuse that flag without `--email`, so the user's own Nextcloud address is never taken as verified. An app's provision event SHALL keep storing the address unverified.

#### Scenario: The flag without an address is refused
@e2e exclude occ command, no browser: PHPUnit tests/Unit/Command/AccountProvisionTest.php
- **GIVEN** Nextcloud user `fatima.elidrissi`
- **WHEN** the operator runs the command with `--verified-email` and no `--email`
- **THEN** it exits 1, says the flag needs an address, and writes nothing

### Requirement: An admin provisions the same account from the Accounts page (REQ-NCL-011)

Portaliq SHALL offer the provisioning of REQ-NCL-009 as the route `POST /api/accounts/provision-user`, behind the staff action `portal.provision` and through the same provisioner as the command, so an admin needs no shell on the server. The Accounts page SHALL offer it as the header action "Give a Nextcloud user access". Each refusal SHALL keep the provisioner's word, and REQ-NCL-010 holds for it.

#### Scenario: An admin gives an existing user access from the Accounts page
@e2e exclude covered by PHPUnit tests/Unit/Controller/NextcloudAccountAdminControllerTest.php and node tests/provision-user.spec.mjs; the browser walk is on the laptop's list
- **GIVEN** the published portal `mijn-conduction` offers the `nextcloud` mode and Nextcloud user `fatima.elidrissi` has no portal account
- **WHEN** an admin with `portal.provision` picks her and the portal in "Give a Nextcloud user access" and gives access
- **THEN** an active `client` account exists with `subjectRef` `fatima.elidrissi`, the same as the command makes
- **AND** a clerk without `portal.provision` is refused with 403 and nothing is written

#### Scenario: A refusal reads as its own sentence
@e2e exclude covered by node tests/provision-user.spec.mjs
- **GIVEN** a portal that does not offer the `nextcloud` mode
- **WHEN** the admin gives a user access on it
- **THEN** the route answers `mode_not_offered` and the dialog says the portal does not offer sign-in with a Nextcloud account
