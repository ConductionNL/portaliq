# portal-settings Specification

## Purpose
A beheerder runs a portal from its settings tab: the portal's details as one form, its domains with their verification state and the end of their certificate, and the list of people who look after the portal. Boards: PtPortalSettings and PtPortal.

## Requirements

### Requirement: A beheerder sees and adds a portal's domains with their state (REQ-PDE-001)

The portal settings tab SHALL list every domain of the portal with its state, "Geverifieerd" or "Wacht op verificatie". A pending domain SHALL show the TXT record name and value it must publish. A beheerder SHALL be able to add a domain and to run the check again, through the existing verification. A domain that is not verified MUST NOT serve the portal.

#### Scenario: A new domain waits for its record
- **WHEN** a beheerder adds `nieuw.zuiddrecht.nl`
- **THEN** the card lists it as "Wacht op verificatie" with the TXT name `_portaliq-verify.nieuw.zuiddrecht.nl` and its token

#### Scenario: The record is published
- **WHEN** the record exists and the beheerder chooses "Opnieuw controleren"
- **THEN** the domain reads "Geverifieerd"

#### Scenario: A hostname with a scheme is refused
- **WHEN** a beheerder enters `https://nieuw.zuiddrecht.nl/`
- **THEN** nothing is added and the card says the address is a plain host name

### Requirement: A verified domain shows when its certificate ends (REQ-PDE-002)

A domain SHALL carry `certificateValidUntil` and `certificateCheckedAt`. A verification run SHALL read the end date of the certificate the host presents on port 443 for a verified domain and store it. A host that does not answer MUST keep its earlier end date and update only `certificateCheckedAt`. The card SHALL show "geldig tot {datum}", or "nog niet gecontroleerd" when there is none.

#### Scenario: The end date is stored
- **WHEN** a verified domain presents a certificate valid until 14 January 2027
- **THEN** the domain's `certificateValidUntil` is that moment and the card reads "geldig tot 14 jan 2027"

#### Scenario: The host does not answer
- **WHEN** the host does not answer on port 443
- **THEN** `certificateValidUntil` keeps its earlier value and `certificateCheckedAt` is updated
- @e2e exclude covered by PortalDomainVerifierTest::testAHostThatDoesNotAnswerKeepsTheEarlierEndDate (phpunit)

### Requirement: A portal lists who looks after it (REQ-PDE-003)

A portal SHALL accept `editors`, a list of `{userId, displayName, role}` with `role` one of `chief-editor` and `editor`. The side column SHALL show them as "Beheerders" with initials, name and role ("Hoofdredacteur", "Redacteur"), and the settings tab SHALL let a beheerder add and remove them. The list MUST NOT grant any right to change pages.

#### Scenario: The list is shown
- **WHEN** the portal lists Pieter Jansen as chief-editor and Anouk Bakker as editor
- **THEN** the card "Beheerders" shows both with their role

#### Scenario: A listed user gains no right
- **WHEN** a user in `editors` is not an administrator and not in a group of "Paginaredacteuren"
- **THEN** the user still cannot change pages

### Requirement: The portal's details are one form (REQ-PDE-004)

The settings tab SHALL offer name, slogan, address in portaliq, organisation, kind, header, languages, the name of the login button, the logo and the websites that may embed the portal as one form. Saving MUST refuse an empty name, an address that is not lowercase letters, digits and dashes, no language, and an embed origin that is not `http(s)://host[:port]`.

#### Scenario: An empty name is refused
- **WHEN** the name is empty and the beheerder saves
- **THEN** nothing is saved and the field says to give the portal a name

#### Scenario: An embed origin is checked
- **WHEN** an origin reads `www.example.nl` without a scheme
- **THEN** nothing is saved and the field says an address looks like https://www.example.nl

### Requirement: The bare address of a portal host must lead to its site (REQ-HRR-001)

When a request for the bare address of the instance (`/`, `/index.php` or `/index.php/`) arrives as a page (GET or HEAD, through `index.php`, not asking for JSON or XML) on a host that matches a verified domain of a published portal, the app MUST answer 302 with a `Location` on the same host: the long address of the site on the domain's `landingRoute` when it is a valid plain path, else the long address of the site's home. This holds for a guest and for a signed-in user. The address MUST be built from the route table and the stored domain entry, never from request input. It MUST be the long address also when the domain declares `servedAtRoot`.

#### Scenario: The main host of a portal
@e2e exclude Needs a second host name on the test instance; covered by PHPUnit tests/Unit/AppInfo/HostRootRedirectBootTest.php through Application::boot(), live check is task T5
- GIVEN a portal with the verified domain `www.gemeente.example` and no landing route
- WHEN a visitor opens `https://www.gemeente.example/`
- THEN the answer is 302 to `/index.php/apps/portaliq/site`

#### Scenario: The host of the signed-in area
@e2e exclude Needs a second host name on the test instance; covered by PHPUnit tests/Unit/AppInfo/HostRootRedirectBootTest.php, live check is task T5
- GIVEN the same portal with the verified domain `mijn.gemeente.example` and `landingRoute: /mijn`
- WHEN a visitor opens `https://mijn.gemeente.example/`
- THEN the answer is 302 to `/index.php/apps/portaliq/site/mijn`, which asks a signed-out resident to sign in

#### Scenario: A landing route that leads elsewhere
- GIVEN a verified domain whose `landingRoute` is `//evil.example`
- WHEN a visitor opens its bare address
- THEN the answer is 302 to the long address of the site's home
- @e2e exclude covered by HostRootRedirectBootTest::testADomainWithALandingPageLeadsThere and SiteAddressingTest::testALandingRouteThatIsNotAPlainPathIsDropped (phpunit)

#### Scenario: A domain that declares root serving without the proxy rule
- GIVEN a verified domain with `servedAtRoot: true`
- WHEN its bare address reaches Nextcloud
- THEN the answer is 302 to the long address, never to `/`
- @e2e exclude covered by HostRootRedirectBootTest::testTheBareAddressOfAPortalHostLeadsToTheSite (phpunit)

### Requirement: Any other host must keep Nextcloud's own root (REQ-HRR-002)

A request on a host that matches no verified domain of a published portal MUST get no redirect from the app, so Nextcloud answers it as it would without the app. An unverified domain MUST be treated as an unknown host, whatever it declares. The host MUST be the one Nextcloud resolved for the request; a `Host` or `X-Forwarded-Host` header from an untrusted client MUST NOT select a portal. When the portals cannot be read, there MUST be no redirect.

#### Scenario: The workplace host
@e2e exclude The test instance has one host; covered by PHPUnit tests/Unit/AppInfo/HostRootRedirectBootTest.php, live check is task T5
- GIVEN no portal lists `cloud.gemeente.example`
- WHEN a guest opens `https://cloud.gemeente.example/`
- THEN Nextcloud sends the guest to its login page, as without the app

#### Scenario: An unverified domain
- GIVEN a portal lists `claimed.example` unverified, with `landingRoute: /mijn`
- WHEN a visitor opens `https://claimed.example/`
- THEN the app sends no redirect
- @e2e exclude covered by PortalResolverTest::testAnUnverifiedDomainDoesNotResolve (phpunit)

#### Scenario: A forged host header
- GIVEN Nextcloud resolves the request host as the workplace host
- WHEN the request carries `Host: www.gemeente.example` from an untrusted client
- THEN the app sends no redirect
- @e2e exclude covered by HostRootRedirectBootTest::testAForgedHostHeaderGetsNoRedirect (phpunit)

#### Scenario: The portals cannot be read
- GIVEN reading the published portals fails
- WHEN a visitor opens the bare address of a portal host
- THEN the app sends no redirect
- @e2e exclude covered by HostRootRedirectBootTest::testAPortalReadThatFailsGetsNoRedirect (phpunit)

### Requirement: An employee must still reach the sign-in of Nextcloud on a portal host (REQ-HRR-003)

The app MUST NOT redirect any request but the bare address as a page. `/login`, every other path, a POST, another entry script (`cron.php`, `status.php`, `remote.php`, the console) and a JSON or XML client MUST be left to Nextcloud on every host.

#### Scenario: Sign-in on a portal host
@e2e exclude Needs a second host name on the test instance; covered by PHPUnit tests/Unit/AppInfo/HostRootRedirectBootTest.php, live check is task T5
- GIVEN a portal with the verified domain `www.gemeente.example`
- WHEN an employee opens `https://www.gemeente.example/login`
- THEN Nextcloud's login page is shown

#### Scenario: Other requests on a portal host
- GIVEN a portal with the verified domain `www.gemeente.example`
- WHEN a request on that host asks for `/apps/files`, posts to `/`, runs `cron.php` or asks for `/` as JSON
- THEN the app sends no redirect
- @e2e exclude covered by HostRootRedirectBootTest::testOnlyTheBareAddressIsRedirected (phpunit)

### Requirement: A verified domain may serve the site at its root (REQ-SRH-001)

A portal domain SHALL accept `servedAtRoot`, a boolean, default false. The site SHALL answer a page at `/apps/portaliq/site/{path}` as it answers `/apps/portaliq/site?route=/{path}`, so a proxy can rewrite the short address of a host to it. When the request host matches a verified domain that declares `servedAtRoot: true`, and the request names no other portal, the site MUST write its links, its history entries and its canonical address as short addresses on that host. Anywhere else it MUST keep the long addresses. A page opened on the long address MUST keep long addresses.

#### Scenario: A page on the short address
@e2e exclude Needs the proxy rule in front of Nextcloud; covered by PHPUnit tests/Unit/Controller/PortalPageControllerHostRootTest.php and tests/site-address.spec.mjs, live check is task T7
- GIVEN a portal with the verified domain `www.gemeente.example`, `servedAtRoot: true`
- AND a proxy that rewrites `/afval` on that host to `/index.php/apps/portaliq/site/afval`
- WHEN a visitor opens `https://www.gemeente.example/afval`
- THEN the page `/afval` of that portal is shown
- AND its canonical address is `https://www.gemeente.example/afval`
- AND a link to `/contact` on it reads `https://www.gemeente.example/contact`

#### Scenario: A domain without the declaration
@e2e exclude PHPUnit tests/Unit/Controller/PortalPageControllerHostRootTest.php and tests/site-address.spec.mjs
- GIVEN a verified domain without `servedAtRoot`
- WHEN a visitor opens the site on that host
- THEN every link is a long address with `?route=`, as before

#### Scenario: The long address on a declaring host
@e2e exclude Unit test in node: tests/site-address.spec.mjs
- GIVEN the domain `www.gemeente.example` declares `servedAtRoot: true`
- WHEN a visitor opens `https://www.gemeente.example/index.php/apps/portaliq/site?route=/afval`
- THEN links on that page are long addresses

### Requirement: A domain may open on a page of its own (REQ-SRH-002)

A portal domain SHALL accept `landingRoute`, a site route with a leading slash. When the request host matches that verified domain and the request names no page, the site MUST open that route. A named page MUST win over it. A value that is not a plain path (a scheme, `//`, a backslash, a query, a fragment, whitespace or a control character) MUST be ignored. One portal MAY carry several domains with different landing routes.

#### Scenario: The host of the signed-in area opens its own landing page
@e2e exclude Needs the proxy rule; covered by PHPUnit tests/Unit/Controller/PortalPageControllerHostRootTest.php
- GIVEN a portal with the verified domains `www.gemeente.example` and `mijn.gemeente.example`, the second with `landingRoute: /mijn`
- WHEN a visitor opens `https://mijn.gemeente.example/`
- THEN the page `/mijn` of that portal is shown, which asks a signed-out visitor to sign in
- AND `https://www.gemeente.example/` shows the home page

#### Scenario: A domain landing route that leads elsewhere shows the home page
- GIVEN a domain whose `landingRoute` is `//evil.example`
- WHEN a visitor opens the bare address of that host
- THEN the home page is shown
- @e2e exclude covered by tests/Unit/Service/SiteAddressingTest.php::testALandingRouteThatIsNotAPlainPathIsDropped and ::testTheRouteIsThePathThenTheParameterThenTheLandingPage (phpunit)

### Requirement: A host that resolves no portal must get no site (REQ-SRH-003)

A request on a host that matches no verified domain, and that names no published portal, MUST resolve to no portal. The path route MUST answer it with 404 and a shell without a portal's title, theme, notices, addressing or landing page. An unverified domain MUST behave as an unknown host, whatever it declares. The host MUST be the one Nextcloud resolved for the request; a `Host` or `X-Forwarded-Host` header from an untrusted client MUST NOT select a portal. A request that names another portal by slug MUST NOT get the domain settings of the host it came in on.

#### Scenario: An unknown host
- GIVEN no portal lists `nobody.example`
- WHEN a request for `/index.php/apps/portaliq/site/afval` arrives on that host
- THEN the answer is 404 with no portal's title or theme
- @e2e exclude covered by PortalResolverTest::testAnUnknownHostDoesNotFallBackToAnySite (phpunit)

#### Scenario: An unverified domain that declares root serving
@e2e exclude PHPUnit tests/Unit/Controller/PortalPageControllerHostRootTest.php and tests/Unit/Service/PortalResolverTest.php
- GIVEN a portal lists `claimed.example` unverified, with `servedAtRoot: true` and `landingRoute: /mijn`
- WHEN a request arrives on that host
- THEN the answer is 404 and no landing page is opened

#### Scenario: A forged host header gets no site
@e2e exclude PHPUnit tests/Unit/Controller/PortalPageControllerHostRootTest.php and tests/Unit/Service/PortalResolverTest.php
- GIVEN Nextcloud resolves the request host as the workplace host
- WHEN the request carries `Host: www.gemeente.example` from an untrusted client
- THEN no portal is selected

### Requirement: The renderer must read and write the addresses of its host (REQ-SRH-004)

The renderer SHALL read the page from `?route=` first, then from the path (the whole path on a short address, the part after the site route on a long one), then from the landing route, then `/`. It SHALL write links and history entries through one helper, keeping only `?portal=` and `?lang=` on a link. An address it writes MUST read back as the route it was written for.

#### Scenario: Back and forward on short addresses
@e2e exclude Unit test in node: tests/site-address.spec.mjs; browser history needs the proxy rule, live check is task T7
- GIVEN a visitor on `https://www.gemeente.example/afval` follows a link to `/contact`
- WHEN the visitor goes back
- THEN the address is `https://www.gemeente.example/afval` and the page `/afval` is shown

### Requirement: A sign-in started on a short address must return to it (REQ-SRH-005)

A sign-in's `returnTo` MUST be accepted as a short address when the request host matches a verified domain that declares `servedAtRoot: true`. A short address is a plain path of the site on that host. A Nextcloud path, a dot segment and every way out of the origin MUST be refused, as for the long address. Anywhere else only the long site address is accepted.

#### Scenario: Back on the short address, signed in
@e2e exclude Needs the proxy rule in front of Nextcloud; covered by PHPUnit tests/Unit/Service/Signin/SiteReturnAddressTest.php, live check is task T7
- GIVEN the domain `www.gemeente.example` declares `servedAtRoot: true`
- WHEN a resident on `https://www.gemeente.example/mijn/inbox` signs in
- THEN the sign-in returns to `https://www.gemeente.example/mijn/inbox`, signed in

#### Scenario: No short address on another host
- GIVEN a host whose domain does not declare `servedAtRoot`
- WHEN a sign-in arrives with `returnTo=/mijn/inbox`
- THEN that address is refused and the sign-in returns to the portal
- @e2e exclude covered by SiteReturnAddressTest::testAShortAddressIsRefusedElsewhere (phpunit)

#### Scenario: A Nextcloud path is not a short address
- GIVEN the domain `www.gemeente.example` declares `servedAtRoot: true`
- WHEN a sign-in arrives with `returnTo=/index.php/apps/files`
- THEN that address is refused
- @e2e exclude covered by SiteReturnAddressTest::testAHostServedAtRootRefusesWhatIsNotASitePage (phpunit)
