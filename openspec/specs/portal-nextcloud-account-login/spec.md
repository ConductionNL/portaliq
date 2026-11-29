# portal-nextcloud-account-login Specification

## Purpose
A person who already has an account on the Nextcloud instance signs in to a
portal with it, without a second password. Nextcloud checks the password; the
portal only turns that Nextcloud session into a portal session. Written after
the fact (7 Oct 2026) for parity row `sig-nextcloud-login`. It describes the
code on development: `lib/Controller/SessionController.php` `nextcloud()`
(route `session#nextcloud`, `GET /portal/api/session/nextcloud` in
`appinfo/routes.php`) and `src/site/lib/authApi.js` `signInRoutes()`, which
draws the "Inloggen met uw account" choice (board PtInloggenDemo). Which sign-in choices a portal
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

#### Scenario: The button follows the declaration
- **GIVEN** a portal whose `authentication.modes` includes `nextcloud`
- **WHEN** the site renders its sign-in menu
- **THEN** it shows "Inloggen met uw account" linking to the Nextcloud sign-in route

### Requirement: Nextcloud checks the password, never the portal (REQ-NCL-002)

The endpoint SHALL NOT be a public page and SHALL read only the caller's current
Nextcloud session. A caller without one SHALL be redirected (302) to Nextcloud's
own login form with `redirect_url` set to this request, and SHALL come back to
the endpoint after signing in.

#### Scenario: Not yet signed in to Nextcloud
- **GIVEN** a visitor with no Nextcloud session
- **WHEN** they choose "Inloggen met uw account"
- **THEN** they are sent to Nextcloud's login form, and after signing in they return to the endpoint

### Requirement: Only an existing, active portal account gets a session (REQ-NCL-003)

The endpoint SHALL look up the `portalAccount` whose `subjectRef` is the
Nextcloud user id and SHALL NOT create one. A missing or non-active account
SHALL answer 403 `no_portal_account`. For an active account it SHALL issue a
portal session with the account's audience (default `client`), its
organisation, the role `<audience>:read` and trust `low`, never higher, so a
portal that gates content on DigiD-level trust is not opened by a Nextcloud
password. When no session can be issued it SHALL answer 503 `not_configured`.

#### Scenario: A Nextcloud user without a portal account
- **GIVEN** a Nextcloud user with no `portalAccount` for their user id
- **WHEN** they sign in through the Nextcloud way in
- **THEN** the answer is 403 `no_portal_account`

#### Scenario: The session's trust stays low
- **GIVEN** an active portal account for the Nextcloud user
- **WHEN** the session is issued
- **THEN** its trust is `low`, so content with `minTrust: substantial` stays closed

### Requirement: The bearer travels in the fragment (REQ-NCL-004)

On success the endpoint SHALL redirect (302) to `returnTo`, or to
`/apps/portaliq/site?portal=<slug>` when none is given, with the bearer in the
URL fragment (`#token=`), so it is never sent to a server or written to a log.

#### Scenario: Back on the portal, signed in
- **GIVEN** an active portal account and a portal declaring `nextcloud`
- **WHEN** the user completes the Nextcloud way in without `returnTo`
- **THEN** the browser lands on `/apps/portaliq/site?portal=<slug>#token=<bearer>`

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
@e2e exclude PHPUnit: tests/Unit/Service/Identity/NextcloudAccountRegistrationTest.php
- **GIVEN** the registration app is disabled, or puts new users in `none` or another group
- **WHEN** the site config is served
- **THEN** `registerUrl` is `''` and no link is drawn

#### Scenario: An e-mail link portal
@e2e exclude PHPUnit and node: tests/Unit/Controller/ContentControllerTest.php and tests/nextcloud-registration-link.spec.mjs
- **GIVEN** a portal whose modes are `["email-link"]` and that names a resident group
- **WHEN** the site config is served
- **THEN** `registerUrl` is `''` and the sign-in page shows no "Account aanmaken"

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
@e2e exclude PHPUnit: tests/Unit/Service/Identity/NextcloudAccountRegistrationTest.php
- **GIVEN** `karin` is in `ondernemers`, which a published portal names as its business group
- **WHEN** `karin` opens portaliq's app page
- **THEN** she is sent to that portal's account route

#### Scenario: Joining and leaving the business group
@e2e exclude PHPUnit: tests/Unit/Listener/ResidentLandingListenerTest.php
- **GIVEN** portal `zuiddrecht` offers `nextcloud` and names `ondernemers` as its business group
- **WHEN** `karin` is added to `ondernemers`, and later removed
- **THEN** her `core`/`defaultapp` is `portaliq`, and after the removal it is gone unless she is still in a group a portal names

#### Scenario: The business group opens no registration link
@e2e exclude PHPUnit: tests/Unit/Service/Identity/NextcloudAccountRegistrationTest.php
- **GIVEN** the registration app puts new users in `ondernemers`, the portal's business group
- **WHEN** the sign-in page is built
- **THEN** there is no "Create an account" link
