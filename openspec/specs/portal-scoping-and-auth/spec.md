# portal-scoping-and-auth Specification

## Purpose

Makes `portal` the unit Portaliq serves: host-based portal resolution, verified
custom domains, per-portal presentation, per-portal authentication with scoped
sessions, and a per-portal CSP. Implements ADR-086 §§2, 8, 11 and supersedes the
unimplemented white-label requirement in `supplier-portal`. Related: ADR-005
(fail-closed), ADR-046 (contribution contract), ADR-082 (throttling).

Archived from the change `portal-scoping-and-auth` (2026-11-22).

## Requirements

### Requirement: A request MUST resolve to exactly one portal, or to none

Portaliq SHALL resolve the serving `portal` from the request host, taken from
the trusted proxy configuration. An unresolved host SHALL return 404. There
SHALL be no default, first or fallback portal.

#### Scenario: An unknown host returns 404 and reveals nothing

- **GIVEN** a request whose host matches no portal
- **THEN** the response is 404
- **AND** no portal's name, theme, logo or content appears in it
- @e2e exclude covered by PortalResolverTest::testAnUnknownHostDoesNotFallBackToAnySite and ContentControllerTest::testAnUnresolvedSiteIsNotFound (phpunit)

#### Scenario: A client-supplied host header does not select a portal

- **GIVEN** a request whose `Host` header is forged to another portal's domain
  while the trusted proxy reports the real one
- **WHEN** the portal is resolved
- **THEN** the trusted value decides
- @e2e exclude covered by PortalResolverTest::testAForgedHostHeaderSelectsNoDomainAndNoPortal (phpunit)

#### Scenario: Two portals on one installation stay separate

- **GIVEN** two portals each with a page at the same route
- **WHEN** each domain is requested
- **THEN** each returns its own page, and neither page is reachable from the
  other's domain by any request parameter
- @e2e exclude covered by PortalResolverTest::testEachHostResolvesToItsOwnSite (phpunit)

### Requirement: A custom domain MUST be verified before it serves

A domain SHALL become active only after Portaliq resolves a
`TXT _portaliq-verify.<domain>` record carrying that portal's nonce. An
unverified domain SHALL behave exactly as an unknown host. Verification SHALL
be re-checked periodically, and a removed record SHALL eventually unbind.

#### Scenario: DNS pointing at Portaliq is not enough

- **GIVEN** a domain resolving to Portaliq with no verification record
- **WHEN** it is requested
- **THEN** it returns 404
- @e2e exclude covered by PortalResolverTest::testAnUnverifiedDomainDoesNotResolve (phpunit)

#### Scenario: Verification succeeds when the record is present

- **GIVEN** the correct TXT record published
- **WHEN** verification runs
- **THEN** the domain becomes active
- **AND** this positive case is tested alongside the negative one, so a
  permanently-failing verifier cannot pass for a working one
- @e2e exclude covered by PortalResolverTest::testAVerifiedHostResolves (phpunit)

#### Scenario: A tenant cannot bind a domain it does not control

- **GIVEN** a portal adding a domain owned by someone else
- **WHEN** verification runs
- **THEN** it fails and the binding stays inactive
- @e2e exclude covered by PortalDomainVerifierTest::testAnotherPortalsTokenDoesNotVerify and PortalDomainVerifierTest::testADomainTheyDoNotListOrABadSlugIsRefused (phpunit)

### Requirement: Presentation MUST resolve per portal at runtime

The portal template SHALL be rendered with the resolved portal's name, logo,
themiq theme reference, locales and feature flags, exposed to the client as
runtime configuration. A hard-coded default SHALL NOT be served.

#### Scenario: Two portals render with different identity

- **GIVEN** two portals with different names and themes
- **WHEN** each is requested
- **THEN** each response carries its own name and theme reference
- **AND** neither carries the literal fallback the portal shipped before this
  change
- @e2e exclude covered by PortalRuntimeConfigResolverTest::testTwoPortalsRenderWithDifferentIdentity (phpunit)

#### Scenario: A portal with no resolvable theme renders unstyled, not misbranded

- **GIVEN** a portal whose theme reference does not resolve
- **WHEN** it is served
- **THEN** the theme is not reported as resolved and the page renders with its
  own defaults, never in another portal's brand (as decided in
  `portaliq-cms`, "A portal's theme MUST change what a visitor sees")
- @e2e exclude covered by PortalRuntimeConfigResolverTest::testAnUnresolvableThemeIsNotReportedAsResolved (phpunit)

### Requirement: Each portal MUST declare its authentication, failing closed

A portal SHALL declare one or more of `public`, `nextcloud`, `local`, `oidc`,
`digid`, `eherkenning`, `eidas`, with provider configuration for `oidc` and an
optional `minTrust` for the government modes. Absent or unparseable
configuration SHALL fail closed to `public` read-only.

#### Scenario: A malformed configuration grants no session and no write

- **GIVEN** a portal with malformed authentication configuration
- **WHEN** a visitor attempts to sign in
- **THEN** no session is issued and no write is permitted
- **AND** anonymous read of published content still works
- @e2e exclude covered by tests/Unit/Auth/PortalAuthConfigTest.php::testAMalformedBlockOffersNoWayIn and tests/Unit/Service/Identity/EmailLink/EmailLinkSettingTest.php::testAMalformedAuthenticationBlockOffersNoLink (phpunit: a malformed block offers no mode to sign in with, so no session is issued and nothing can write, while readsPublicly() keeps published content readable)

#### Scenario: An OIDC portal accepts only its configured provider

- **GIVEN** a portal configured with one OIDC provider
- **WHEN** an assertion from a different provider is presented
- **THEN** it is refused
- @e2e exclude covered by SessionControllerTest::testOidcCallbackAcceptsOnlyTheProviderTheStartPortalNames (phpunit)

#### Scenario: A government mode enforces its trust level

- **GIVEN** a portal declaring `minTrust: substantial`
- **WHEN** a session below that level is presented
- **THEN** the protected surface is refused
- @e2e exclude covered by ContentControllerTest::testASessionBelowTheTrustFloorIsRefusedAsForbidden (phpunit)

### Requirement: A session MUST be scoped to the portal that minted it

A session SHALL be valid only on the portal that issued it.

#### Scenario: A session does not cross portals

- **GIVEN** a session minted for portal A
- **WHEN** it is presented to portal B on the same installation
- **THEN** it is not accepted
- **AND** the refusal is indistinguishable from an invalid session — it does
  not reveal that the session is valid elsewhere
- @e2e exclude covered by BearerSessionResolverTest::testAPortalBoundSessionResolvesOnlyWhereItsPortalIsAdmitted and PortalSessionServiceTest::testAPortalSessionStaysOnItsPortalThroughARefresh (phpunit)

#### Scenario: Two portals on one host do not share a session

- **GIVEN** two portals served from one host that resolves to neither, told
  apart by `?portal=<slug>`, and a browser tab holding a session minted for
  portal A
- **WHEN** a page of portal B reads with that session and names portal B (the
  `X-Portaliq-Portal` header or `?portal=`)
- **THEN** the session is not accepted
- **AND** a request that names portal A, or names no portal, keeps the session
  as before
- @e2e exclude covered by PortalSessionScopeTest::testNoServingPortalRefusesABoundSessionOnAnotherNamedPortal and PortalSessionScopeTest::testOnlyTheServingPortalAdmitsItsSession (phpunit)

### Requirement: Frame-ancestors MUST be derived per portal

The portal's `Content-Security-Policy: frame-ancestors` SHALL be built from the
serving portal's configuration. A wildcard SHALL NOT be emitted.

#### Scenario: A portal with no declared embedders forbids framing

- **GIVEN** a portal declaring no permitted embedders
- **WHEN** its page is served
- **THEN** `frame-ancestors` permits none
- @e2e exclude covered by PortalPageControllerTest::testOnlyTheMeasurementMayFrameTheSiteAndOnlyFromItsOwnOrigin and PortalRuntimeConfigResolverTest::testAMalformedFrameAncestorsListFailsClosed (phpunit)

#### Scenario: A declared embedder is permitted, and only that one

- **GIVEN** a portal permitting one origin
- **WHEN** its page is served
- **THEN** `frame-ancestors` names that origin and no other
- @e2e exclude covered by PortalEmbedControllerTest::testOnlyTheDeclaredEmbedderMayFrameTheForm (phpunit)

#### Scenario: The wildcard is gone

- **GIVEN** any served portal response
- **WHEN** its headers are inspected
- **THEN** `frame-ancestors` is never `*`
- @e2e exclude covered by PortalPageControllerTest::testOnlyTheMeasurementMayFrameTheSiteAndOnlyFromItsOwnOrigin and PortalEmbedControllerTest::testTheFrameAncestorsComeFromThisFormsOwnList (phpunit)

### Requirement: A contribution MUST target a portal without changing the contract

A leaf app's `PortalContributionProvider` SHALL continue to satisfy ADR-046
unchanged. A contribution SHALL name the portal it appears on, and SHALL NOT
carry portal identity, navigation, theme or authentication.

#### Scenario: An existing provider keeps working

- **GIVEN** procest's, pipelinq's or shillinq's existing provider
- **WHEN** the aggregate is built for a portal it targets
- **THEN** its collections and actions appear, with no provider signature
  changed
- @e2e exclude covered by PortalContributionFilterTest::testAContributionWithNoTargetAppearsOnEveryPortal (phpunit)

#### Scenario: A contribution does not leak across portals

- **GIVEN** a contribution targeting portal A
- **WHEN** portal B's manifest is requested
- **THEN** it does not appear
- @e2e exclude covered by PortalContributionFilterTest::testADeclaredTargetIncludesTheNamedPortalAndExcludesOthers (phpunit)

### Requirement: A portal may be closed to signed-out visitors
A portal record MAY set `closed: true`. For a caller without a portal session the content API SHALL
then refuse every page with 401 `authentication_required` and the portal's sign-in modes, except the
accessibility statement route `/toegankelijkheid` and the in-site routes that the portal's footer
menus (every menu whose position is not 0) link to. The page list SHALL name only those routes, the
menus SHALL be only the footer menus, and the glossary, news, search, lookup, catalogue and
contribution reads SHALL answer the same 401. The site SHALL open the own area at `/`, so a
signed-out visitor sees the portal's sign-in page, and SHALL show that sign-in on any other refused
route. On the bare address the site SHALL keep the address as it is: it SHALL NOT write `?route=`
or a page path for the sign-in, nor for the overview it opens there after the sign-in. A caller with a session SHALL read the portal as on an open portal. Without the key, or with
any other value, the portal SHALL stay open as before. The check SHALL be made by the server, not
only by the site.

#### Scenario: a signed-out visitor opens a closed portal's start
- **GIVEN** the portal `mijn-commonground` with `closed: true`
- **WHEN** a visitor who is not signed in opens `https://mijn.commonground.nu/`
- **THEN** the address stays `https://mijn.commonground.nu/` and the page is the portal's sign-in page, without the header menu "Wat je krijgt / De apps / Pakketten / Hoe het werkt / Vertrouwen"
- @e2e exclude covered by tests/client-portal-chrome.spec.mjs 'a closed portal starts in its own area, and both client portals are closed' and 'a portal without a public start keeps its bare address for the own area', tests/full-page-signin.spec.mjs 'a closed portal signed out on its sign-in is the whole page' (node) and tests/Unit/Controller/ContentControllerTest.php::testAClosedPortalShowsASignedOutCallerOnlyItsFooter (phpunit: signed out, the menus are the footer only, so the header menu is not served)

#### Scenario: the client signs in on the bare address
- **GIVEN** the same portal and a visitor on `https://mijn.commonground.nu/`
- **WHEN** they sign in with the portal's own form
- **THEN** the page is the overview and the address still reads `https://mijn.commonground.nu/`
- **AND** a link they follow from there writes its own route as usual
- @e2e exclude covered by tests/client-portal-chrome.spec.mjs 'a portal without a public start keeps its bare address for the own area' (node: the bare address is kept for the overview and its sub-routes; a route outside the own area writes its own address)

#### Scenario: the content API refuses a non-public page
- **GIVEN** the same portal
- **WHEN** a caller without a session reads `GET /api/content/page?route=/&portal=mijn-commonground`
- **THEN** the answer is 401 with `error: authentication_required` and the portal's modes
- @e2e exclude covered by tests/Unit/Controller/ContentControllerTest.php::testAClosedPortalRefusesASignedOutCallerItsStart and ::testAClosedPortalRefusesASignedOutCallerItsGlossary (phpunit: 401, `authentication_required` and the portal's modes, without reading the page)

#### Scenario: the legal pages stay public
- **GIVEN** the same portal, whose footer menu links to `/toegankelijkheid`
- **WHEN** a caller without a session reads that page
- **THEN** the page is served
- @e2e exclude covered by tests/Unit/Controller/ContentControllerTest.php::testAClosedPortalServesItsFooterPagesSignedOut and tests/Unit/Service/Cms/ClosedPortalTest.php::testPublicRoutesAreTheStatementAndTheFootersInSiteLinks (phpunit: the statement and every page a footer menu links are served signed out)

#### Scenario: a signed-in client reads the portal as before
- **GIVEN** the same portal and a caller with a portal session
- **WHEN** they read the menus and the page at `/`
- **THEN** every menu and the page are served as on an open portal
- @e2e exclude covered by tests/Unit/Controller/ContentControllerTest.php::testAClosedPortalReadsAsOpenWithASession (phpunit: with a session the page is served and both menus come back)

### Requirement: A closed portal's sign-in fills the page
On a closed portal (`closed: true`) the site SHALL show its sign-in page to a signed-out visitor as
the whole page: without the header region, the hero region and the footer region, so no site
header, menu, breadcrumb or footer stands around it, and the sign-in fills the viewport edge to
edge. The portal's languages and its legal links (the accessibility statement and the links of the
footer's legal strip, plus the footer column that links the statement, since that column is not shown) SHALL stay reachable from a short row inside the page. Signed in, on a legal
page, and on an open portal the site SHALL keep its header and footer as before.

#### Scenario: the sign-in of a closed portal has no site chrome
- **GIVEN** the portal `mijn-conduction` with `closed: true` and a split sign-in page
- **WHEN** a visitor who is not signed in opens `https://mijn.conduction.nl/`
- **THEN** the page holds no site header and no site footer, the brand panel and the form together span the full width and at least the full height of the viewport
- **AND** a row in the page links the other language and the accessibility statement
- @e2e exclude covered by tests/full-page-signin.spec.mjs 'a closed portal signed out on its sign-in is the whole page', 'the header, hero and footer regions stay out of a full-page sign-in', 'the split fills the viewport and lets go of the reading width' and 'the languages and legal links stay reachable inside the page' (node)

#### Scenario: legal links that live in a footer column reach the sign-in row
- **GIVEN** the portal `mijn-commonground` with `closed: true`, no legal strip, and a footer column "Over deze website" linking Toegankelijkheid and Privacy
- **WHEN** a visitor who is not signed in opens `https://mijn.commonground.nu/`
- **THEN** the row in the page links Toegankelijkheid and Privacy, each once, beside the languages
- @e2e exclude covered by tests/site-accessibility-statement.spec.mjs 'the full-page sign-in keeps the legal links a footer column carries' and "the shell's full-page sign-in row reads signInLegalLinks" (node)

#### Scenario: an open portal keeps its chrome on the sign-in
- **GIVEN** a portal without `closed`
- **WHEN** a signed-out visitor opens `/mijn`
- **THEN** the sign-in page stands between the site header and the site footer as before
- @e2e exclude covered by tests/full-page-signin.spec.mjs 'an open portal, a session or a public page keep the chrome' (node)

### Requirement: The Conduction sign-in panel may carry the hex wave
A split sign-in panel MAY name `motif: "hex-wave"`. The site SHALL then draw the beating hex grid of
board conduction/SignInAnimated behind the panel's words, with nextcloud-vue's `mountHexWave` and
its stylesheet (the same source thematiq's Nextcloud login uses, change login-hex-wave), loaded on
demand. Under `prefers-reduced-motion: reduce` the grid SHALL stand still. Any other motif value is
dropped by the server, and a panel without the motif SHALL draw no grid, so only a set that draws
hexes gets them; mijn-conduction names it, mijn-commonground does not.

#### Scenario: the Conduction panel beats
- **GIVEN** the portal `mijn-conduction`, whose sign-in panel names `motif: "hex-wave"`
- **WHEN** a signed-out visitor opens the portal
- **THEN** the panel holds an `aria-hidden` hex grid behind its words, animated unless the visitor asked for reduced motion
- @e2e exclude covered in part by tests/full-page-signin.spec.mjs 'only a split panel that names the hex-wave motif beats', "the wave is nextcloud-vue's mountHexWave, loaded on demand" and 'mijn-conduction names the hex wave, mijn-commonground does not' (node); the aria-hidden grid and the reduced-motion stop belong to nextcloud-vue's mountHexWave and are not asserted here

#### Scenario: the commonground panel keeps its own look
- **GIVEN** the portal `mijn-commonground`, whose panel names no motif
- **WHEN** a signed-out visitor opens the portal
- **THEN** the panel holds no hex grid
- @e2e exclude covered by tests/full-page-signin.spec.mjs 'mijn-conduction names the hex wave, mijn-commonground does not' and 'only a split panel that names the hex-wave motif beats' (node: a panel without a motif draws no wave)

### Requirement: A closed portal paints once
The page config the server inlines with the site shell SHALL carry `closed` for the serving portal.
On a closed portal the site SHALL ask for the session first, beside the portal read, and SHALL show
only a quiet ground (no site header, no site footer, no loading line) until the portal, the session,
the route and the sign-in have loaded, so a visitor sees one first paint and one final layout:
the sign-in when signed out, the signed-in page when signed in. A signed-out visitor of a closed
portal SHALL NOT cause the glossary, contributions or editing-context reads; they are read once a
session exists. The quiet ground SHALL be the sign-in's own ground from the document's first frame:
the server names it on the document before any script runs (the panel's colour when the sign-in
fills the page with its panel, the sign-in ground otherwise), and the skip link stays off screen
until it has focus, also before the stylesheets have applied.

#### Scenario: a closed portal's first frame is its sign-in's ground
- **GIVEN** the portal `mijn-conduction` with `closed: true` and a full-bleed sign-in panel
- **WHEN** a signed-out visitor opens `/`
- **THEN** no white or light frame and no bare skip link is on screen before the sign-in; every frame stands on the panel's colour
- @e2e exclude covered by tests/full-page-signin.spec.mjs "a closed portal's document stands on its sign-in ground from the first frame" and 'the skip link stays off screen until focused, before any sheet has loaded' (node)

#### Scenario: a signed-out visitor opens a closed portal
- **GIVEN** the portal `mijn-conduction` with `closed: true`
- **WHEN** a signed-out visitor opens `/`
- **THEN** no site header, footer or "Loading…" line is on screen before the full-page sign-in
- **AND** the browser sent no glossary, contributions or editing-context request
- @e2e exclude covered by tests/full-page-signin.spec.mjs 'a closed portal holds its first paint until the boot settles', 'while it holds, the shell draws no header, footer or loading line' and 'a signed-out visitor of a closed portal causes no 401 reads', and tests/site-shell-load-site.spec.mjs 'a closed portal reads no glossary or contributions for a visitor without a session' (node)

#### Scenario: a signed-in client opens a closed portal
- **GIVEN** the portal `mijn-conduction` with `closed: true`
- **WHEN** a signed-in client opens `/`
- **THEN** the sign-in is never on screen before the overview
- @e2e exclude covered by tests/full-page-signin.spec.mjs 'a closed portal holds its first paint until the boot settles' and 'an open portal, a session or a public page keep the chrome' (node: the page stays hidden until the session read settles, and with a session the sign-in is not the page)
