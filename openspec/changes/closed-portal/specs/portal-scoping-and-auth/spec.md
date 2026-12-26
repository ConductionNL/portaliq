## ADDED Requirements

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

#### Scenario: the client signs in on the bare address
- **GIVEN** the same portal and a visitor on `https://mijn.commonground.nu/`
- **WHEN** they sign in with the portal's own form
- **THEN** the page is the overview and the address still reads `https://mijn.commonground.nu/`
- **AND** a link they follow from there writes its own route as usual

#### Scenario: the content API refuses a non-public page
- **GIVEN** the same portal
- **WHEN** a caller without a session reads `GET /api/content/page?route=/&portal=mijn-commonground`
- **THEN** the answer is 401 with `error: authentication_required` and the portal's modes
- @e2e exclude covered by ContentControllerTest::testAClosedPortalRefusesASignedOutCallerItsStart (phpunit)

#### Scenario: the legal pages stay public
- **GIVEN** the same portal, whose footer menu links to `/toegankelijkheid`
- **WHEN** a caller without a session reads that page
- **THEN** the page is served
- @e2e exclude covered by ContentControllerTest::testAClosedPortalServesItsFooterPagesSignedOut (phpunit)

#### Scenario: a signed-in client reads the portal as before
- **GIVEN** the same portal and a caller with a portal session
- **WHEN** they read the menus and the page at `/`
- **THEN** every menu and the page are served as on an open portal
- @e2e exclude covered by ContentControllerTest::testAClosedPortalReadsAsOpenWithASession (phpunit)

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

#### Scenario: legal links that live in a footer column reach the sign-in row
- **GIVEN** the portal `mijn-commonground` with `closed: true`, no legal strip, and a footer column "Over deze website" linking Toegankelijkheid and Privacy
- **WHEN** a visitor who is not signed in opens `https://mijn.commonground.nu/`
- **THEN** the row in the page links Toegankelijkheid and Privacy, each once, beside the languages

#### Scenario: an open portal keeps its chrome on the sign-in
- **GIVEN** a portal without `closed`
- **WHEN** a signed-out visitor opens `/mijn`
- **THEN** the sign-in page stands between the site header and the site footer as before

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

#### Scenario: the commonground panel keeps its own look
- **GIVEN** the portal `mijn-commonground`, whose panel names no motif
- **WHEN** a signed-out visitor opens the portal
- **THEN** the panel holds no hex grid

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

#### Scenario: a signed-out visitor opens a closed portal
- **GIVEN** the portal `mijn-conduction` with `closed: true`
- **WHEN** a signed-out visitor opens `/`
- **THEN** no site header, footer or "Loading…" line is on screen before the full-page sign-in
- **AND** the browser sent no glossary, contributions or editing-context request

#### Scenario: a signed-in client opens a closed portal
- **GIVEN** the portal `mijn-conduction` with `closed: true`
- **WHEN** a signed-in client opens `/`
- **THEN** the sign-in is never on screen before the overview
