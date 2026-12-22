# portaliq-cms Specification

**Status**: partially implemented — see "What is implemented" below
**Scope**: portaliq
**OpenSpec changes**:

- [portal-cms-content-model](../../changes/archive/2026-10-09-portal-cms-content-model/) _(archived 2026-10-09)_
- [portal-scoping-and-auth](../../changes/archive/2026-11-22-portal-scoping-and-auth/) _(archived 2026-11-22)_
- [portal-headless-content-api](../../changes/portal-headless-content-api/)
- [portal-shared-runtime](../../changes/portal-shared-runtime/)
- [contribution-landing-page-action](../../changes/contribution-landing-page-action/)
- [portals-open-site-action](../../changes/archive/2026-09-10-portals-open-site-action/)
- [news-and-newsletter-authoring](../../changes/archive/2026-10-09-news-and-newsletter-authoring/) _(archived 2026-10-09)_
- [events-and-signups](../../changes/events-and-signups/)
- [extracurricular-activity-offer](../../changes/extracurricular-activity-offer/)
- [activity-parental-consent](../../changes/activity-parental-consent/)

## Purpose

Portaliq is the fleet's headless CMS (ADR-086). Its public content API is the
contract; the built-in portal renderer (ADR-084) is one consumer of that API,
with no privileged path of its own. Content is scoped to a `portal`, which
owns its domains, theme, authentication and locales, so one Organisation can
run several branded portals.

> **Vocabulary.** The unit was called `website` in the first draft of this
> spec and in the register schema. It is `portal` everywhere now — schema id,
> property name, query parameter, service and test class. `website` in an
> older document means `portal`; there is no second concept.

This document is the CANONICAL spec for the implemented subset. Requirements
still being designed live in the change deltas listed above until they ship.

## What is implemented

Verified live on a disposable rig 2026-08-15 (`portaliq-p2-rig`, :8321), with
24 e2e tests and 21 unit tests. Every requirement below carries its evidence.
Rows added after that sweep name their own verification in the row itself —
the date, rig and test counts above are not retroactively theirs.

| Requirement | State |
| --- | --- |
| A request resolves to exactly one portal, or none | implemented |
| A custom domain is verified before it serves | **guard** implemented; the DNS TXT check that SETS the flag is not |
| All content is scoped to a portal | implemented |
| A page body is a grid or markdown | implemented |
| Unpublished content is indistinguishable from absent | implemented |
| Reads are cached, keyed by audience | implemented, with event-driven invalidation |
| Content is served in the requested language | implemented in the content API (#703), unit-tested; the built-in renderer does not yet send a chosen language |
| Markdown does not execute at a public origin | implemented |
| Only explicitly public widgets render | implemented — via a local allow-list until nc-vue's registry carries `public` |
| The renderer does not depend on Nextcloud globals | implemented |
| The content API is sufficient without the built-in renderer | implemented — proven by a Docusaurus build |
| Editors have an admin surface for CMS content | implemented — declarative manifest pages; the publish-time validation rules are not |
| The Portals overview opens a portal's public site | implemented — verified 2026-09-10 on an isolated NC 34 rig with four seeded portals, plus 14 unit assertions and 2 e2e tests ([archived change](../../changes/archive/2026-09-10-portals-open-site-action/)) |

**Not implemented, and specified elsewhere rather than left implied:**

- Per-portal authentication is declared in the schema and ENFORCED NOWHERE.
  Every portal currently behaves as `public` read-only, which happens to match
  the specified fail-closed default. That is a coincidence, not an
  implementation. The renderer now offers the sign-in door where a portal
  declares one; nothing guards what is behind it.
- The admin surface creates and edits content, but enforces none of the
  publish-time rules `portal-cms-admin-ui` specifies: a route is not checked
  for uniqueness within its portal, a portal with no page at `/` can still be
  published, and there is no domain-verification trigger.

> Per-portal theming WAS on this list and is not any more — the token
> stylesheet is resolved server-side and consumed by the renderer, and two
> portals now compute different colours. See the theme requirement below.

**A measured consequence of the authentication gap, stated because the
contribution bridge otherwise reads as under-delivering:** twelve apps ship a
`PortalContributionProvider` and all twelve conform to ADR-046 — conventional
FQCN, `getContribution()`, and eleven of twelve correctly do NOT implement
Portaliq's interface (the twelfth is Portaliq's own). But surveyed on
2026-08-15, **only Portaliq's own provider publishes an ANONYMOUS surface**;
every leaf app publishes exclusively to `citizen`, `client`, `supplier` or
`employee`, all authenticated audiences.

So the public contributions endpoint correctly returns one contribution today.
That is the contract working, not the bridge failing — and a visitor will see
the leaf apps' services only once authentication is enforced.

Related: ADR-086 (headless CMS), ADR-084 (the built-in renderer), ADR-022 /
ADR-070 (OR-backed persistence), ADR-005 (fail-closed), ADR-082 (throttling).

## Requirements

### Requirement: A request MUST resolve to exactly one portal, or to none

The serving `portal` SHALL be resolved from an explicit portal slug, or from
the request host taken from the trusted proxy configuration. An unresolved host
SHALL produce a not-found response. There SHALL be no default, first or
fallback portal.

#### Scenario: An unknown host reveals nothing

- **GIVEN** a request whose host matches no portal
- **THEN** the response is 404
- **AND** no portal's title, theme or slug appears in the body
- @e2e `tests/e2e/site-multisite.spec.ts` (S7)

#### Scenario: A single configured portal is still not a default

- **GIVEN** exactly one portal exists
- **WHEN** a request arrives for a host it does not claim
- **THEN** nothing resolves
- @e2e exclude unit-tested — `tests/Unit/Service/PortalResolverTest.php::testASingleConfiguredSiteIsStillNotADefault`; the single-portal case is where a "just use the only one" shortcut is most tempting and would go unnoticed until a second portal existed

#### Scenario: A named portal that does not exist does not fall through to the host

- **GIVEN** an explicit portal slug that matches no portal
- **THEN** nothing resolves, and the request is not served by whichever portal
  owns the hostname it arrived on
- @e2e `tests/e2e/site-multisite.spec.ts` (S7b)

### Requirement: A custom domain MUST be verified before it serves

A domain SHALL serve only when its `verified` flag is true. An unverified
domain SHALL behave exactly as an unknown host.

#### Scenario: An unverified domain does not serve

- **GIVEN** a domain bound to a portal with `verified: false`
- **THEN** requests for it return 404
- @e2e `tests/e2e/site-multisite.spec.ts` (S6)

#### Scenario: A verified domain does serve

- **GIVEN** a verified domain on the SAME portal
- **THEN** requests for it are served
- **AND** this positive case runs alongside the refusal, because a verifier
  that refuses everything is indistinguishable from a working one when only
  the refusal is tested
- @e2e `tests/e2e/site-multisite.spec.ts` (S6)

### Requirement: All content MUST be scoped to a portal

Every menu, page and glossary term SHALL belong to exactly one portal, and
every read SHALL be filtered by it. An unscoped read SHALL return nothing
rather than everything.

#### Scenario: Two portals publishing the same route do not leak

- **GIVEN** two portals each publishing `/over-ons`
- **THEN** each host returns its own page and neither is reachable from the
  other
- @e2e `tests/e2e/site-multisite.spec.ts` (S5, S5b)

#### Scenario: An unscoped read returns nothing

- **GIVEN** a content read with no portal
- **THEN** it returns empty rather than every portal's content
- @e2e exclude unit-tested — `tests/Unit/Service/CmsReaderTest.php::testAnUnscopedReadReturnsNothing`; the failure mode is a cross-tenant leak that renders normally, so it is asserted at the seam rather than through the UI

### Requirement: A page body MUST be either a widget grid or markdown

`page.body.type` SHALL be `grid` or `markdown`. A markdown body SHALL be
stored and served as SOURCE. A grid body SHALL carry canonical manifest-v2
widget placements.

#### Scenario: Markdown is served as source

- **GIVEN** a markdown page containing a code fence and a table
- **WHEN** it is read through the API
- **THEN** the markdown source is returned, with no HTML introduced
- @e2e `tests/e2e/site-content.spec.ts` (S2)

#### Scenario: A grid page renders on the shared 12-column geometry

- **GIVEN** a grid page with two half-width widgets on one row
- **WHEN** it renders
- **THEN** they occupy the same row and different columns
- @e2e `tests/e2e/site-content.spec.ts` (S1)

### Requirement: Unpublished content MUST be indistinguishable from absent content

A draft page SHALL NOT be served, and its response SHALL be byte-identical to
that for a route that never existed.

#### Scenario: A draft and an unknown route answer identically

- **GIVEN** a draft page and a non-existent route
- **THEN** both return 404 with identical bodies
- **AND** a published route returns 200 — the control that distinguishes a
  working filter from one that hides everything
- @e2e `tests/e2e/site-security.spec.ts` (S4)

### Requirement: Public content reads MUST be cached, keyed by audience

Content responses SHALL be cached by portal, kind, selector, locale AND
audience. Per-visitor responses SHALL be marked `private, no-store`; anonymous
published content SHALL be publicly cacheable. Cached entries SHALL be
invalidated on a content write, not by expiry alone.

#### Scenario: Anonymous and authenticated responses are marked differently

- **GIVEN** the same endpoint requested with and without an `Authorization`
  header
- **THEN** the anonymous response is publicly cacheable and the authenticated
  one is `private, no-store`
- @e2e `tests/e2e/site-security.spec.ts` (S8)

#### Scenario: The audience component is load-bearing

- **GIVEN** the audience removed from the cache key
- **THEN** the key test fails
- @e2e exclude unit-tested — `tests/Unit/Service/CmsReaderTest.php::testAudienceIsPartOfTheCacheKey`, observed failing with the component removed; a header assertion cannot show that two responses occupy different cache slots

#### Scenario: Creating a page clears the cached miss for its route

- **GIVEN** a route that has been requested and 404ed
- **WHEN** a page is created at that route
- **THEN** the next request serves it, without waiting for a TTL
- @e2e `tests/e2e/site-security.spec.ts` (S8b)

### Requirement: Content MUST be served in the language the visitor asked for

A portal declares the `locales` it publishes in; the first is its default. A
request's locale SHALL be resolved against that list, a regional tag (`en-GB`)
by its language (`en`), and an unknown one SHALL become the default. A request
that names no locale SHALL be served in the browser's language
(`Accept-Language`) when the portal declares it, as the document language is,
and otherwise in the default; a portal with `defaultLocaleWins` serves its
default to every browser. A publicly cacheable answer SHALL say it varies on
`Accept-Language`. A translation is a second content row with the
same identity and another `locale`; a row without a `locale` is written for
every language.

One page SHALL be served per route: the page in the requested locale; failing
that the page in the portal's default locale; failing that a page without a
locale; and only then whichever page the route has, so a page that exists in
some language is never answered as absent. The page list SHALL name each route
once, in the language a read of that route would serve.

Menus and glossary terms SHALL be translated as a set: the rows in the
requested locale when it has any, otherwise the rows in the default locale,
and in both cases every row without a locale. The cached response SHALL stay
keyed by the requested locale, so one language's content never fills
another's cache slot.

#### Scenario: A request without a locale follows the browser

- **GIVEN** a portal with `locales: ["nl", "en"]`
- **WHEN** a browser asking for `en-GB` reads the site, its menus or a page
  without a `locale` parameter
- **THEN** the English content is served
- **AND** a browser asking for `fr-FR` is served the Dutch default
- @e2e exclude covered by ContentControllerTest::testWithoutALocaleTheBrowsersLanguageIsServed and ::testAnUndeclaredBrowserLanguageGetsTheDefault (phpunit)

#### Scenario: Two pages at one route each serve their own language

- **GIVEN** a portal with `locales: ["nl", "en"]` and two published pages at
  `/over-ons`, one `nl` and one `en`
- **WHEN** the page is requested with `locale=en` and with `locale=nl`
- **THEN** each request is served the page in its own language
- **AND** each is cached under its own locale's key
- @e2e exclude unit-tested — `tests/Unit/Service/CmsReaderTest.php::testEachLocaleGetsItsOwnPageAtTheSameRoute` and `::testEachLocalesPageIsCachedUnderItsOwnKey`; the built-in renderer does not yet send a chosen language, so no browser path reaches the English page

#### Scenario: A language without a translation gets the default

- **GIVEN** a route with a Dutch and an English page, the English one stored first
- **WHEN** the page is requested in a locale that has no page there
- **THEN** the Dutch page, in the portal's default locale, is served
- @e2e exclude covered by CmsReaderTest::testAnUntranslatedLocaleIsServedThePortalsDefault (phpunit)

#### Scenario: Content from before a second language keeps being served

- **GIVEN** a page, a menu and a glossary term stored without a `locale`
- **WHEN** a translation of the page is added in `en`
- **THEN** the unmarked page is still served in Dutch and the translation in English
- **AND** the unmarked menu and term are served in both languages

### Requirement: Markdown MUST NOT execute at a public origin

Markdown rendered by the portal renderer SHALL be sanitised. No script,
`javascript:` href or event-handler attribute SHALL survive into the DOM.

#### Scenario: Hostile markdown is neutralised and the prose survives

- **GIVEN** a page whose markdown carries a script tag, a `javascript:` link
  and an `onerror` attribute
- **THEN** none executes and none remains in the DOM
- **AND** the surrounding prose still renders — the control that distinguishes
  sanitising from discarding
- @e2e `tests/e2e/site-security.spec.ts` (S9)

### Requirement: Only explicitly public widgets MUST render at a public origin

The portal renderer SHALL mount only widget keys that are explicitly public.
Anything else SHALL render an inert placeholder without preventing the rest of
the page from rendering.

#### Scenario: A non-public widget degrades and the page survives

- **GIVEN** a grid page with one non-public widget among two public ones
- **THEN** the non-public one renders a placeholder and the others render
  normally
- @e2e `tests/e2e/site-security.spec.ts` (S10)

### Requirement: The portal renderer MUST NOT depend on Nextcloud globals

The renderer SHALL boot and render with `OC`, `OCA` and `OCP` absent, reading
its configuration from the initial-state channel when present and from a
runtime global otherwise.

#### Scenario: The portal renders with the globals deleted

- **GIVEN** the Nextcloud globals removed before the bundle runs
- **THEN** the title, menu and page still render
- @e2e `tests/e2e/site-security.spec.ts` (S11)

### Requirement: A contribution MUST be scoped to the portal it targets

A leaf app's contribution SHALL appear on a portal it targets and SHALL NOT
appear on one it does not. A contribution that declares no target SHALL appear
on every portal — the ADR-046 contract is unchanged, and a contribution is a
capability descriptor rather than tenant data. A malformed target SHALL fail
closed. The public endpoint SHALL serve only the ANONYMOUS aggregate.

#### Scenario: A declared target includes and excludes in one comparison

- **GIVEN** a contribution naming one portal
- **THEN** that portal receives it and another does not
- **AND** both are asserted from one input, because a filter that kept nothing
  would satisfy the exclusion alone
- @e2e exclude unit-tested — `tests/Unit/Contribution/PortalContributionFilterTest.php`; the rig has no multi-portal contribution fixture, and the failure mode is a cross-tenant surface that renders normally, so it is asserted at the seam and mutation-tested (both fail-closed branches observed breaking the suite when flipped)

#### Scenario: An untargeted contribution still reaches every portal

- **GIVEN** a provider written before portal targeting existed
- **THEN** it appears unchanged on every portal
- @e2e exclude unit-tested — `tests/Unit/Contribution/PortalContributionFilterTest.php::testAContributionWithNoTargetAppearsOnEveryPortal`

#### Scenario: The subject-scoped aggregate is never served publicly

- **GIVEN** the public contributions endpoint
- **THEN** it consults only the anonymous aggregate, and its response is
  publicly cacheable — a per-visitor aggregate in a shared cache slot is a
  leak that happens at the edge
- @e2e `tests/e2e/site-content.spec.ts` (S19)

### Requirement: A portal MUST offer only the sign-in routes it declares

The renderer SHALL derive its sign-in affordances from the portal's declared
`authentication.modes`, read from the public content API. A portal declaring
only `public` SHALL offer NO sign-in affordance. An unknown or malformed mode
SHALL produce none.

This requirement covers the DOOR, not a guard. Per-portal authentication is
still enforced nowhere — see "Not implemented" above — and nothing in the
renderer's auth surface may be read as gating content.

#### Scenario: A public-only portal offers no way to sign in

- **GIVEN** a portal declaring `modes: ['public']`
- **THEN** no sign-in affordance renders
- **AND** a portal declaring `digid` alongside it DOES offer one — the pair is
  asserted together, because a derivation that returned nothing at all would
  satisfy the first half by itself
- @e2e exclude unit-tested — `tests/site-auth.spec.mjs`; ten assertions over
  the mode derivation, including the mixed list, an unknown mode and a
  malformed value. The rig's portals are all `public`, so a browser test could
  only ever observe the absence

#### Scenario: A signed-out visitor still gets the portal

- **GIVEN** an auth edge that cannot be reached
- **THEN** the page still renders its public content, signed out
- @e2e `tests/e2e/site-content.spec.ts` (S21)

### Requirement: The public site MUST read as the portal's own to a visitor who never signs in

An anonymous visit SHALL be the ordinary state of a public portal: the session
probe SHALL answer it without an error, and the page SHALL carry the portal's
brand only, never the platform's.

#### Scenario: An anonymous visitor is not an error

- **GIVEN** a visitor without a credential
- **WHEN** the site probes the session edge
- **THEN** the probe answers 200 with `authenticated: false`
- **AND** a bearer that is present and does not resolve still answers 401, so
  the failure signal for an expired or tampered token stays
- **AND** the page loads without a console error

#### Scenario: The site wears no platform chrome

- **GIVEN** an anonymous visitor on the public site
- **THEN** no Nextcloud header renders and the page text does not name Nextcloud
- **AND** the portal's page and navigation still render, so the page is whole
  rather than blank

### Requirement: A portal's theme MUST change what a visitor sees

The serving portal's `theme` SHALL resolve to a themiq token stylesheet that is
loaded before the renderer boots. Two portals referencing different themes
SHALL compute different styles. A theme that does not resolve SHALL render
UNSTYLED rather than in another portal's brand.

#### Scenario: Two portals compute different styles

- **GIVEN** two portals referencing different themiq themes
- **WHEN** each is rendered
- **THEN** their COMPUTED heading colours differ — asserted on the computed
  value, never on the theme class name, because a class with no tokens behind
  it is exactly the state this requirement replaced
- @e2e `tests/e2e/site-multisite.spec.ts` (S20)

#### Scenario: An unresolvable theme renders unstyled, not misbranded

- **GIVEN** a portal whose theme names no shipped stylesheet
- **THEN** no token stylesheet is emitted and the page renders with its own
  defaults

These scenarios hold the NL Design System adoption to computed style and
geometry, the only place its defects showed (`tests/e2e/site-design-system.spec.ts`).

#### Scenario: The design system token layer is present

- **GIVEN** the public site
- **THEN** the `--utrecht-*` tokens the renderer's rules read resolve to values,
  not to each declaration's own fallback, and the secondary navigation computes
  the reference colour

#### Scenario: The webfonts the app ships load

- **GIVEN** the public site after `document.fonts.ready`
- **THEN** every Roboto face it asks for loads and none errors
- **AND** text set in it measures differently from the fallback face

#### Scenario: A submenu opens as a dropdown without growing the navigation bar

- **GIVEN** a navigation item with child items
- **WHEN** its submenu opens
- **THEN** the submenu is positioned absolutely and the navigation bar keeps
  its reference height of 55px, open or closed

#### Scenario: An open dropdown closes on navigation

- **GIVEN** a submenu opened by activating its parent item
- **WHEN** the visitor follows a link
- **THEN** the dropdown is hidden and does not cover the content of the next page

#### Scenario: Escape closes an open dropdown

- **GIVEN** an open submenu
- **WHEN** the visitor presses Escape
- **THEN** the dropdown is hidden

#### Scenario: The footer renders both bands

- **GIVEN** the public site's footer
- **THEN** it renders two bands with their own padding (96px and 28px) and
  different backgrounds

#### Scenario: Footer text is readable on its band

- **GIVEN** a footer band
- **THEN** its links compute a colour clearly distant from the band's background

#### Scenario: Main content shares the navigation and footer column

- **GIVEN** the public site
- **THEN** the navigation, the main content and the footer start in the same
  column

### Requirement: The content API MUST be sufficient without the built-in renderer

Every capability of the built-in renderer SHALL be reachable through the public
content API, and a consumer that is not the renderer SHALL be able to
reproduce a portal from it alone.

#### Scenario: A Docusaurus build reproduces a portal from the API alone

- **GIVEN** a portal with a menu, markdown pages and glossary terms
- **WHEN** the Docusaurus plugin builds against the public API
- **THEN** the portal is reproduced, and every request it made was a public
  content endpoint
- @e2e exclude proven by a separate consumer project rather than a browser
  test — `docusaurus-portaliq-proof` intercepts its own outbound calls and
  fails the run if any is not a `/api/content/` endpoint, which is the check a
  Playwright spec cannot make from inside the renderer

### Requirement: A page may carry a hero image reference

The `page` schema MUST carry an optional `heroImage` property — a string
reference/URL to an image, rendered by a `hero`-keyed widget when present.
This is additive: a page with no `heroImage` behaves exactly as before this
change.

#### Scenario: A page created with a hero image renders it

- GIVEN a `page` object whose `heroImage` is set
- WHEN the page is served
- THEN the hero widget's rendered props include the image reference
- @e2e exclude schema/render-plumbing contract — no distinct portaliq UI flow ships changed hero rendering in this change; covered by `LandingPageProvisioningServiceTest` asserting the field is written through unchanged

### Requirement: A public page may embed a lead-capture form widget

The public site renderer MUST support a `form`-keyed widget
(`src/site/components/FormBlock.vue`, registered locally in
`WidgetGrid.vue`'s `PUBLIC_WIDGETS` map — no change to the shared
`@conduction/nextcloud-vue` library) that renders the fields, `submitLabel`
and `consentText` of a bound `form` object and submits through the existing
anonymous contribution-create endpoint. An unrecognised `widgetKey` (an older
deployed bundle, before this change ships) MUST continue to degrade to the
existing inert placeholder — this addition changes nothing about that
fallback.

#### Scenario: A landing page renders its bound form and accepts a submission

- GIVEN a `page` whose grid body includes a `form`-keyed widget bound to an active `form` object's id
- WHEN a visitor loads the page
- THEN the form's declared fields, `submitLabel`, and `consentText` render
- AND submitting the form with valid values succeeds without a portal session
- @e2e site-form-submission.spec.ts — "a visitor submits the landing page form and it is recorded"

### Requirement: The Portals overview MUST open a portal's public site

The Portals index page in the Portaliq admin SHALL offer, per portal row, an
action that opens that portal's public site in a new browser tab. The action
SHALL address the site by the row's `slug` through the app's own site route
(`portalPage#site`) resolved with Nextcloud's URL generator, so the link holds
on instances with and without URL rewriting, and the slug SHALL be
percent-encoded and sent exactly as stored, because portal resolution compares
it verbatim. When the row carries no usable slug, the action SHALL inform the
administrator rather than report a success nobody can see.

The action SHALL NOT read `window.open`'s return value as a success signal.
The tab is opened with `noopener`, which severs the WindowProxy, so the HTML
standard returns null for the tab it DID open ("If noopener is true, then
return null"). A refused tab is therefore indistinguishable from an opened one
at this call site and is left to the browser's own blocked-popup indicator;
severing the opener is the property worth keeping, since the opened document
renders portal-authored content.

The action's LABEL is deliberately English on both locales: the shared
row-action component renders `action.label` verbatim and injects no
translator, and the library's own built-in entries (view, edit, copy, delete)
are English for the same reason. The Dutch strings ship anyway, so the label
becomes live the day the library translates them; every message the action
itself shows does go through the app's translator.

#### Scenario: An administrator opens a published portal from the overview

- GIVEN an administrator on the Portals overview with a published portal whose slug is known
- WHEN they choose "Open portal" in that row's action menu
- THEN a new tab opens on the app's site route carrying that row's slug as the `portal` parameter
- AND the site renders that portal's own title
- @e2e portals-open-site.spec.ts — "the row action opens the portal site in a new tab"

#### Scenario: A slug that needs escaping stays intact

- GIVEN a portal row whose slug contains a character that is unsafe in a query string
- WHEN the action builds the site URL
- THEN the slug is percent-encoded in the `portal` parameter, so the site resolves the portal the row names and no other
- AND the slug is sent exactly as stored, without trimming
- @e2e exclude asserted in tests/open-portal-site.spec.mjs; no seeded portal carries an escaping-relevant slug, and tagging a browser test with this scenario would certify a branch that test cannot fail on

#### Scenario: A portal without a slug reports instead of linking

- GIVEN a portal row whose `slug` is empty, absent, or only whitespace
- WHEN the administrator chooses "Open portal"
- THEN no tab is opened
- AND the administrator is told the portal has no slug yet
- @e2e exclude asserted in tests/open-portal-site.spec.mjs; the CMS seed provisions no slugless portal, and a browser test that opens no tab and reads a toast adds nothing the unit assertions do not already pin

#### Scenario: A successful open is never reported as a failure

- GIVEN a browser that severs the opener reference, so `window.open` returns null for the tab it did open
- WHEN the administrator chooses "Open portal" on a row with a usable slug
- THEN the tab opens with `noopener,noreferrer` and the action reports the address it opened
- AND no failure message is shown
- @e2e portals-open-site.spec.ts — "the row action opens the portal site in a new tab"

#### Scenario: The built-in row actions survive the addition

- GIVEN the Portals overview with the action installed
- WHEN an administrator opens a row's action menu
- THEN "Open portal" is offered alongside the built-in view, edit, copy and delete entries rather than in place of them
- @e2e portals-open-site.spec.ts — "the pre-existing row actions still work alongside it"

### Requirement: A portal without a published home page MUST be reported as a configuration error

A portal's root route `/` is a CMS page slot like any other, and an absent page
there answers not found. That answer is correct and SHALL NOT change: the
router SHALL NOT redirect a signed-in visitor from the root to the signed-in
area, because the root is content the editor owns.

What SHALL change is that a portal cannot reach that state unnoticed. The
Portaliq admin SHALL report, on the page where an administrator configures one
portal, whether that portal has a home page. A home page is a page of this
portal whose `route` is exactly `/` and whose `status` is `published`. Any
other state is a configuration error:

- no page at `/` at all, so the root has no content to serve;
- a page at `/` that is still a draft, so the root serves nothing until it is
  published.

The report SHALL name the portal, SHALL say which of the two states applies,
and SHALL say what a home page is in the terms an editor acts on: the route
`/` and the status `published`. It SHALL NOT block saving a portal, creating
one, or publishing it. A portal is routinely configured before its pages
exist, so a refusal would make the normal order of work impossible.

The read SHALL be admin-only. It answers whether a draft page exists at a
route, which is exactly the existence oracle the public content API withholds,
so it SHALL NOT be reachable without an administrator's session.

#### Scenario: A portal with no page at its root reports the error

- **GIVEN** an administrator on a portal's page, and that portal has no page whose route is `/`
- **WHEN** the page loads
- **THEN** the portal is reported as having no home page
- **AND** the report names the portal and says a home page is a published page at the route `/`
- **AND** nothing about the portal is blocked or changed
- @e2e exclude asserted in tests/portal-home-page.spec.mjs and PortalHomePageTest; both URLs of a route-less portal serve the byte-identical SPA shell, so a browser assertion on the site adds nothing, and the admin widget's own states are read from the controller this suite pins

#### Scenario: A draft at the root is reported as a draft, not as absent

- **GIVEN** a portal whose only page at `/` has status `draft`
- **WHEN** the administrator opens that portal's page
- **THEN** the report says the home page is still a draft
- **AND** it names the draft page, so the administrator can open and publish it
- @e2e exclude covered by PortalHomePageTest::testADraftAtTheRootIsADraftNotAnAbsence (phpunit)

#### Scenario: A published page at the root clears the error

- **GIVEN** a portal with a published page whose route is `/`
- **WHEN** the administrator opens that portal's page
- **THEN** no configuration error is reported
- **AND** the report confirms the portal has a home page
- @e2e exclude asserted in tests/portal-home-page.spec.mjs; the cleared state is the absence of a finding, which the unit assertions pin against all three classifications at once

#### Scenario: The report is reached by the page an administrator already opens

- **GIVEN** the Portal page in the Portaliq admin manifest
- **WHEN** its widgets and layout are read
- **THEN** the home-page report is one of them, placed above the portal's own fields
- **AND** its type resolves in the component registry, and the address it reads matches the route the app declares
- @e2e exclude asserted in tests/portal-home-page.spec.mjs, which compares the widget's address against appinfo/routes.php; a widget registered but never placed is the defect this scenario exists to catch, and it is visible in the manifest, not in a browser

### Requirement: An activity MUST be able to require a guardian's consent, recorded on the sign-up

`activityOffer` SHALL carry `consentRequired` (boolean) and `consentStatement`
(the text a guardian agrees to). An activity whose `consentRequired` is true and
whose `consentStatement` is empty SHALL NOT open; staff open activities on
learniq's staff side, which refuses it with 422 `no_consent_statement`
(decision 286). When `consentRequired` is true, a sign-up SHALL carry
`acceptedStatement` equal to the current `consentStatement`; a missing or
different text SHALL be refused with 422 `consent_required` before anything is
written. An accepted sign-up SHALL store `consent: {statement, grantedByRef,
grantedAt}` with the statement as agreed, the signing guardian and the time.
When `consentRequired` is false, no consent record SHALL be written.

#### Scenario: A sign-up without the consent text is refused
@e2e exclude {an API refusal with no screen in this change; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testConsentIsRequiredAndRecorded}

- **GIVEN** an open activity with `consentRequired: true` and a consent text
- **WHEN** a guardian signs up their child without `acceptedStatement`, or with an older text
- **THEN** the answer SHALL be 422 `consent_required` and no sign-up SHALL exist

#### Scenario: The agreed text is kept on the sign-up
@e2e exclude {a stored-record assertion; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testConsentIsRequiredAndRecorded}

- **GIVEN** that activity
- **WHEN** the guardian sends back the exact consent text
- **THEN** the sign-up SHALL store the text, the guardian and the time of agreement

#### Scenario: An activity needing consent does not open without a text
@e2e exclude {an ownership reference; opening is specified and tested in learniq's school-activities-staff-side change}

- **GIVEN** a draft with `consentRequired: true` and no `consentStatement`
- **WHEN** staff open it on learniq's staff side
- **THEN** the answer SHALL be 422 `no_consent_statement`

### Requirement: Where photos are taken, a guardian's own sign-ups MUST carry the child's photo consent

`activityOffer` SHALL carry `photosTaken` (boolean). When it is true, every
entry in the guardian's own `mySignups` SHALL carry `photoConsent`, read through
`GuardianAudienceFixtureReader::photoConsentGranted()` for the signing guardian
and child (purpose `news`). An absent consent entry SHALL read as false. When
`photosTaken` is false, `photoConsent` SHALL be absent. The staff roster with
each child's photo consent is specified in learniq, change
`school-activities-staff-side`, on board `learniq/LqActivities` (decision 286).

#### Scenario: A guardian sees the photo consent on their own sign-up

- **GIVEN** an activity with `photosTaken: true` and a guardian's confirmed child without photo consent on file
- **WHEN** the guardian reads their own sign-ups
- **THEN** that sign-up SHALL carry `photoConsent: false`

### Requirement: An event is authored per school, group or child, with guardian RSVP

An `event` OpenRegister schema (register `portaliq`) MUST carry `title`,
`description`, `start`/`end` (date-time), the same `target` shape as
`newsItem` (`schoolRef?`/`groupRefs[]?`/`childRefs[]?`, at least one
present), `status` (`draft`|`published`), `rsvpEnabled` (bool), and an
optional `signupRoles[]` (`{id, label, capacity}`). A guardian MUST be able
to RSVP (`yes`|`no`|`maybe`) for one of their own children to a published,
in-audience event with `rsvpEnabled: true`; a second RSVP by the same
guardian for the same child on the same event MUST update the existing
response rather than create a second one (upsert, not append).

#### Scenario: A group-targeted event reaches only that group's guardians

- GIVEN a published `event` targeting one group with `rsvpEnabled: true`
- WHEN a guardian whose audience includes that group reads the feed
- THEN the event appears
- AND a guardian outside that group, school and every targeted child never
  sees it
- @e2e exclude backend audience-scoping contract — identical matcher to
  `news-and-newsletter-authoring`'s `NewsAudienceMatcher`; covered by
  PHPUnit, no distinct portaliq UI ships a group picker in this change

#### Scenario: A second RSVP updates, it does not duplicate

- GIVEN a guardian who already RSVP'd `maybe` for their child on an event
- WHEN they RSVP `yes` for the same child on the same event
- THEN exactly one RSVP record exists for that guardian+child+event, now
  reading `yes`
- @e2e exclude idempotency invariant — pinned by
  `EventRsvpServiceTest::testASecondRsvpUpdatesRatherThanDuplicates`; no UI
  surface distinguishes a first RSVP from a change of mind

### Requirement: A sign-up role enforces its capacity server-side

A `signupRoles` entry (`{id, label, capacity}`) accepts guardian sign-ups
(activiteitenplanner/ouderhulp — findings 9.8) up to its `capacity`. A
sign-up attempt against a role already at capacity MUST be refused with a
machine-readable reason and MUST NOT be recorded — the check happens
server-side before any write, not only as a disabled button in the UI (the
gap several corpus competitors leave implicit, e.g. Kwieb's "participation
limits").

#### Scenario: A sign-up is accepted while capacity remains

- GIVEN a role with `capacity: 2` and zero current sign-ups
- WHEN a guardian signs up
- THEN the sign-up is recorded and the role shows 1 of 2 taken
  UI ships a live capacity counter in this change
- @e2e exclude covered by EventSignupServiceTest::testASignupIsAcceptedWhileCapacityRemains (phpunit)

#### Scenario: A sign-up is refused once the role is full

- GIVEN a role with `capacity: 1` and one existing sign-up
- WHEN a second guardian attempts to sign up for the same role
- THEN the attempt is refused before any write, with a reason naming the
  role is full
- @e2e exclude fail-closed capacity invariant — pinned by
  `EventSignupServiceTest::testASignupIsRefusedOnceTheRoleIsFull`, asserting
  the write is never attempted; no UI surface

### Requirement: A term-long activity MUST be offered to guardians with the places staff set in learniq

An `activityOffer` schema (register `portaliq`) SHALL carry `title`, `kind`
(`club`, `sport`, `culture`, `trip`, `course`, `other`), the `target` shape
`schoolEvent` uses, `termStart`, optional `termEnd` and `signupDeadline`,
`capacity` (at least 1), `waitlistEnabled`, `sessions[]` (`{id, start, end?,
location?}`), `supervisorRefs[]`, `childrenPerSupervisor`, `paymentRequested`
and `status` (`draft`, `open`, `closed`). It SHALL NOT carry an amount; a place
that costs money SHALL be paid through a shillinq payment request (D19). How
staff set the places by capacity and supervision, and refuse to open an
activity without a place, is specified in learniq, change
`school-activities-staff-side`, on board `learniq/LqActivities` (decision 286).
Portaliq SHALL offer a guardian only the places that rule gives.

#### Scenario: A guardian is offered the places supervision allows
@e2e exclude {a derived number on the server; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testPlacesAreTheLowerOfCapacityAndSupervision}

- **GIVEN** an open activity with `capacity: 20`, two supervisors and `childrenPerSupervisor: 8`
- **WHEN** a guardian in its audience reads it
- **THEN** the activity SHALL offer 16 places

### Requirement: A guardian MUST be able to sign up one of their own children, with a waiting list when full

A guardian SHALL see every non-draft activity in their audience, each with the
places left and their own children's sign-ups (never another guardian's). A
guardian SHALL be able to sign up one of their own children for an open
activity before its `signupDeadline`. The child SHALL get a confirmed place
while places remain, a waiting-list position when the activity is full and
`waitlistEnabled` is true, and a 422 `activity_full` otherwise. A child with a
sign-up that is not withdrawn SHALL NOT be signed up twice (409). An activity
outside the guardian's audience and a child who is not the guardian's own
SHALL both answer the same 404, with nothing written. A closed activity or a
passed deadline SHALL answer 422 `signup_closed`.

#### Scenario: The last place, then the waiting list
@e2e exclude {needs two guardian sessions against a live portal; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testAFullActivityWaitlistsInOrder}

- **GIVEN** an open activity with one place left and `waitlistEnabled: true`
- **WHEN** two guardians each sign up a child, one after the other
- **THEN** the first child SHALL be confirmed
- **AND** the second SHALL be waitlisted at position 1

#### Scenario: Another guardian's child is refused like an unknown activity
@e2e exclude {an absence of access, observable only at the seam; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testAChildWhoIsNotTheGuardiansOwnIsRefused}

- **GIVEN** an open activity in the guardian's audience
- **WHEN** the guardian signs up a child who is not in their own children
- **THEN** the refusal SHALL be the same as for an activity that does not exist
- **AND** no sign-up SHALL be written

### Requirement: A freed place MUST go to the child who waited longest

When a confirmed sign-up is withdrawn, or staff add supervisors on learniq's
staff side so the places grow, the waitlisted children SHALL be confirmed in
the order they signed up until the places are full. Withdrawing a waitlisted
sign-up SHALL promote nobody. A guardian SHALL be able to withdraw only a
sign-up of one of their own children.

#### Scenario: A withdrawal promotes the first child on the list
@e2e exclude {an ordering rule on stored rows; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testAWithdrawalPromotesTheLongestWaitingChild}

- **GIVEN** a full activity with two waitlisted children, the older sign-up first
- **WHEN** a guardian withdraws a confirmed child
- **THEN** the older waitlisted child SHALL be confirmed and the other SHALL stay waitlisted

#### Scenario: More supervisors make more places
@e2e exclude {an ownership reference; supervisors are specified and tested in learniq's school-activities-create-close-supervise change}

- **GIVEN** a full activity with one supervisor, `childrenPerSupervisor: 2` and three waitlisted children
- **WHEN** staff set two supervisors on learniq's staff side
- **THEN** two waitlisted children SHALL be confirmed in sign-up order

### Requirement: Attendance per session MUST be marked on learniq's staff side

Marking a child present, absent or excused for an activity's session SHALL be
specified in learniq, change `school-activities-staff-side`, on board
`learniq/LqActivities` (decision 286). The attendance rows SHALL refer to the
portaliq `activityOffer` and its sign-ups.

#### Scenario: A supervisor takes the activity register in learniq
@e2e exclude {an ownership reference; the behaviour is specified and tested in learniq's school-activities-staff-side change}

- **GIVEN** a supervisor of an open activity
- **WHEN** they take the register for a session
- **THEN** they SHALL do so on learniq's Activiteiten page

### Requirement: Staff MUST be able to raise the contribution for an activity's confirmed places, and portaliq MUST write the reference

`POST /apps/portaliq/api/activities/{id}/contributions` SHALL need a Nextcloud
session (403 without one). It SHALL answer 404 for an unknown activity and 422
`payment_not_requested` when the activity's `paymentRequested` is not true. The
body SHALL carry `amount` (above zero), `voluntary` (boolean) and
`administrationId`, and MAY carry `description` (default: the activity title),
`invoiceDate`, `dueDate`, `revenueAccount` and `language`; a body without the
three SHALL answer 400 `invalid_charge` with no call to shillinq. Portaliq
SHALL raise through shillinq's `ContributionRaiseService::raise()` one recipient
per `confirmed` sign-up of the activity that has no `paymentRequestRef`, in
chunks of at most 200, with the chargeable `{app: portaliq, type:
activity-offer, register: portaliq, schema: activityOffer, id: <activity id>}`,
`kind: activity`, the debtor `{portalSubjectRef: guardianRef, name, email}` read
from the guardian's `portalAccount`, and the beneficiary `{type: learner, id:
childRef}`. A sign-up whose guardian account has no name or email SHALL be
reported `failed` with `no_contact_details` and SHALL NOT be sent. For every
result that is `raised` or `skipped` with a `paymentRequestId`, portaliq SHALL
write that id into the sign-up's `paymentRequestRef`. Portaliq SHALL NOT store
the amount. Without shillinq the answer SHALL be 503 `shillinq_unavailable`;
shillinq's refusal of the staff member SHALL be 403 `forbidden`; shillinq's
refusal of the charge SHALL be 400 `invalid_charge`; any other failure SHALL be
502 `raise_failed`.

#### Scenario: Staff raise the club fee and each place gets its reference
@e2e exclude {needs shillinq installed with a payment action for the staff member; asserted in tests/Unit/Service/ActivityContributionServiceTest.php::testConfirmedPlacesAreRaisedAndReferenced}

- **GIVEN** an activity with `paymentRequested: true`, two confirmed places, one waitlisted place and one confirmed place that already has a reference
- **WHEN** staff raise it with `amount: 25`, `voluntary: true` and `administrationId: adm-school-1`
- **THEN** shillinq SHALL receive two recipients, each with the activity as chargeable, the child as beneficiary and the guardian as debtor
- **AND** both sign-ups SHALL carry the returned `paymentRequestId` in `paymentRequestRef`

#### Scenario: A repeated raise bills nobody twice
@e2e exclude {shillinq's idempotency answer; asserted in tests/Unit/Service/ActivityContributionServiceTest.php::testASkippedResultStillWritesTheStandingReference}

- **GIVEN** a place shillinq already billed, whose reference write failed last time
- **WHEN** staff raise again
- **THEN** shillinq SHALL answer `skipped` with the standing request, and portaliq SHALL write that id into the sign-up

#### Scenario: A guardian without contact details is reported, the rest are raised
@e2e exclude {a data-quality branch; asserted in tests/Unit/Service/ActivityContributionServiceTest.php::testAGuardianWithoutContactDetailsIsReportedAndNotSent}

- **GIVEN** two confirmed places, one guardian account without an email
- **WHEN** staff raise
- **THEN** only the other place SHALL be sent, and the answer SHALL report the first as `failed` with `no_contact_details`

#### Scenario: No contribution is asked, or shillinq is missing
@e2e exclude {refusals before any call; asserted in tests/Unit/Controller/ActivityControllerTest.php::testContributionsMapsEachRefusal}

- **GIVEN** an activity with `paymentRequested: false`, or an instance without shillinq
- **WHEN** staff raise
- **THEN** the answer SHALL be 422 `payment_not_requested`, or 503 `shillinq_unavailable`, and no sign-up SHALL change

### Requirement: Newsletter and emergency recipients come from the school app

When the newsletter preflight, the newsletter send check or the emergency push resolve which guardians a target reaches, the result MUST include every active portal account of the `parent` audience whose audience, read from the school app through `LeafGuardianAudienceReader`, matches the target by the same rule the news feed uses. Guardians with an interim `guardianAudienceFixture` row MUST still be matched on that row, and MUST NOT be resolved a second time through the school app. Pending and void accounts MUST NOT be counted.

#### Scenario: The preflight counts a real guardian of the group
- GIVEN learniq declares `guardianAudience` and a guardian with an active portal account has a child in group 7
- AND no fixture row exists for that guardian
- WHEN staff runs the preflight for a newsletter targeted at group 7
- THEN the recipient count includes that guardian
- @e2e exclude backend enumeration contract, pinned by `GuardianAudienceFixtureReaderTest::testGuardiansMatchingAddsTheGuardiansTheSchoolAppResolves`; no staff screen shows the preflight in this change

#### Scenario: An emergency push reaches a real guardian of the school
- GIVEN the same guardian
- WHEN staff sends an emergency push targeted at the child's school
- THEN the push is delivered to that guardian and counted in `recipientCount`
- @e2e exclude the push controller only forwards `guardiansMatching()`, pinned by `EmergencyPushControllerTest`; the enumeration by `GuardianAudienceFixtureReaderTest`

#### Scenario: A fixture guardian is matched on the fixture only
- GIVEN a guardian with a fixture row in group 5 whose school app audience says group 7
- WHEN staff targets group 7
- THEN that guardian is not counted
- @e2e exclude precedence rule, pinned by `GuardianAudienceFixtureReaderTest::testGuardiansMatchingAddsTheGuardiansTheSchoolAppResolves` (the fixture guardians are handed to the school app as already resolved, so it never counts them again)

### Requirement: A guardian's news audience comes from the school app

A contribution serving the `parent` audience MAY declare `guardianAudience` with `children` (a collection id whose rows are the guardian's children), `schoolField` (the child field naming the school) and `groups` (`{collection, field}` naming the children's groups). When the interim fixture holds no row for a guardian, the guardian's audience MUST be read from those collections through the subject-scoped collection reader, with the guardian's own scope claim and via join. A fixture row MUST still take precedence.

#### Scenario: A school-wide news item reaches a guardian of the school
- GIVEN learniq declares `guardianAudience` and a guardian's child belongs to school S
- AND a teacher publishes a news item targeted at school S
- WHEN the guardian opens the news page in the portal
- THEN the item is listed
- @e2e learniq `tests/e2e/po-parent-flows.spec.ts`
- @e2e exclude covered by NewsAudienceMatcherTest::testMatchesOnSchool (phpunit)

#### Scenario: A guardian of another school does not see it
- GIVEN a guardian whose children belong to another school
- WHEN they open the news page
- THEN the item is not listed
- @e2e exclude covered by NewsAudienceMatcherTest::testNoOverlapDoesNotMatch (phpunit)

### Requirement: A news item carries the moment it was published

Publishing a news item MUST set `publishedAt` to the server's current time, never to a value from the request. Taking it back MUST clear `publishedAt`. The guardian's news feed and the record page's news block MUST sort newest first on `publishedAt`, then `@self.published`, then `@self.created`. On upgrade, every published item without `publishedAt` MUST get its creation moment. The staff News list MUST show the date, and a guardian's news item MUST say "Gepubliceerd op" with the date.

#### Scenario: A draft published today is today's news
- GIVEN a draft written in August and an item published last week
- WHEN staff publish the draft today
- THEN the draft carries today's `publishedAt` and the parent's feed lists it first
- @e2e exclude pinned by `NewsControllerTest::testPublishStampsTheMomentAndTakeBackClearsIt`, `NewsFeedReaderTest::testFeedSortsOnThePublishMomentFirst` and the node test "a draft written long ago and published today is the newest news"; the live check on :8090 is in the PR

#### Scenario: Taking an item back clears the moment
- GIVEN a published item
- WHEN staff take it back
- THEN it is a draft without `publishedAt`

#### Scenario: Existing news keeps its order
- GIVEN items published before this change, without `publishedAt`
- WHEN the app upgrades
- THEN each gets its creation moment, and a second run changes nothing
- @e2e exclude covered by BackfillNewsPublishedAtTest::testAPublishedItemWithoutTheMomentTakesItsCreationMoment (phpunit; asserts the second run writes nothing)

#### Scenario: The parent sees when an item went out
- GIVEN a published item with `publishedAt` 2026-10-03
- WHEN the parent opens Nieuws
- THEN the item says "Gepubliceerd op 3-10-2026"
- @e2e exclude covered by tests/site-inbox-pages.spec.mjs 'a news item says when it was published, and nothing while it has no date' (node)

### Requirement: The header must never name a person by a number

The site header MUST name a signed-in resident by their portal account's display name. A display name equal to the subject reference or to the account's identity number, or made of digits only (a BSN, a KvK number), MUST NOT be served by the session endpoint nor shown by the site: the account pill then shows a person icon and "Ingelogd". Which name an account carries is set by provisioning or the broker, not by this rule.

#### Scenario: A BSN stored as the display name
- GIVEN a portal account whose `displayName` is `999993653`, its identity number
- WHEN the resident signs in on the site
- THEN the session's `displayName` is empty and the account pill reads "Ingelogd"
- @e2e exclude covered by SessionAccountFactsTest::testABsnStoredAsTheDisplayNameIsNotServed (phpunit) and tests/site-chrome.spec.mjs 'the account pill is named after its visible name, then "Ingelogd als ..., naar ...", and without a name shows a person icon and "Ingelogd"' (node)

### Requirement: The header must name the signed-in person, never their reference

The session endpoint MUST answer the portal account's display name as `displayName`, and MUST answer `''` when the account has none or when the value equals the subject reference. The site header MUST show an account pill with the initials and that name, linking to the own area, and "Ingelogd" when no name is known. The pill's accessible name MUST read "Ingelogd als {name}, naar {own area}", or "Ingelogd, naar {own area}" without a name. The header MUST NOT show the subject reference.

#### Scenario: A parent with a name on her account
- GIVEN Fatima Hulstkamp's portal account carries the display name "Fatima Hulstkamp"
- WHEN she signs in on the Dutch parent portal
- THEN the account pill shows "Fatima Hulstkamp" with her initials
- AND its accessible name reads "Ingelogd als Fatima Hulstkamp, naar Mijn Wilgenboom"

#### Scenario: An account without a name
- GIVEN a portal account without a display name
- WHEN its holder signs in
- THEN the account pill reads "Ingelogd" and shows no reference
- @e2e exclude covered by tests/site-signed-in-shell.spec.mjs 'the account pill reads "Ingelogd als {name}, naar {own area}", and without a name "Ingelogd, naar {own area}"' (node)

### Requirement: A menu block must show the portal's navigation in groups

The site MUST offer a public `siteNavigation` block that renders one vertical list in groups: for a signed-in resident their own items, in the same groups as the menu beside `/mijn`, then each header menu under its title. The block MUST be a navigation landmark with an accessible name, MUST give each group a heading, MUST mark the current page with `aria-current="page"`, and MUST collapse its groups behind a button with `aria-expanded` at phone width. The shell MUST supply the groups; a placement MUST NOT be able to change where the links lead.

#### Scenario: A parent scans the side menu
- GIVEN the `wilgenboom` portal carries the block in its side region
- AND Fatima Hulstkamp is signed in and reads one of the school's information pages
- WHEN the page renders
- THEN the menu shows her own items in the groups of the menu beside `/mijn`, and the site's pages under the menu title
- AND the page on screen is marked as the current page

#### Scenario: A phone
- GIVEN the same page at phone width
- WHEN it renders
- THEN the groups are folded behind a "Menu" button that reports whether it is expanded

### Requirement: A page with a menu block must leave the header menu out

When the CMS page on screen carries a `siteNavigation` block in its side region or its main grid, the header MUST NOT render its menu, and MUST keep the logo, the language, the account controls and sign-out. When the side region holds the block, it MUST render as a column before and to the left of the content, and above the content at phone width. The portal's side region MUST apply to every CMS page that does not state its own. The signed-in area (`/mijn`) MUST keep its own resident menu and MUST NOT show the block's column as well.

#### Scenario: The header without its menu
- GIVEN a page with the block in its side region
- WHEN it renders
- THEN the header shows no menu links and still shows the account pill and "Uitloggen"

### Requirement: Staff write, change and publish news on a News screen

Portaliq's Nextcloud app MUST offer a News page where a signed-in staff member sees every news item with its audience and status, writes a new one, changes one and publishes it or takes it back. The audience MUST be chosen as the whole school or one or more groups. Every write MUST go through the staff authoring routes (`POST /api/news`, `PUT /api/news/{id}`, `PUT /api/news/{id}/publish`, `PUT /api/news/{id}/unpublish`), which keep `NewsController`'s staff guard; the screen MUST NOT write news through the object API.

#### Scenario: A teacher writes news for the whole school and publishes it
- GIVEN a teacher signed in to Nextcloud at a school whose school app declares `guardianAudience`
- WHEN they open News, write a title and text, choose the whole school and save
- THEN the item is listed as a draft for the whole school
- AND when they publish it, a guardian of that school reads it in the portal

#### Scenario: A change keeps everything the server owns
- GIVEN a published news item with read receipts
- WHEN staff change its text and audience
- THEN the title, text and audience change and the status, author and read receipts stay as they were
- @e2e exclude backend contract, pinned by `NewsControllerTest::testUpdateChangesTheTextAndAudienceOnly`

#### Scenario: A save without an audience is refused
- GIVEN staff choose "one or more groups" and pick none
- WHEN they save
- THEN the screen names what is missing and nothing is written

### Requirement: The school and group choices come from the school app

`GET /api/news/audiences` MUST return the schools and groups a staff member can choose, each `{id, label}`. For every contribution that declares `guardianAudience`, the groups MUST come from `groups.options` (`{register?, schema}`) when declared, else from the `$ref` the groups field carries in its collection's schema; the schools likewise from `schoolOptions`, else from the `$ref` of `schoolField` on the children's schema. The option objects MUST be read as the signed-in staff member with OpenRegister's access rules on. When no source resolves, the list MUST be empty and the screen MUST ask for a reference instead.

#### Scenario: The groups follow the field reference
- GIVEN learniq's `enrolment.cohortId` carries `$ref: Cohort`
- WHEN a teacher opens the News dialog
- THEN the groups they may read are offered by name
- @e2e exclude covered by NewsAudienceOptionsTest::testGroupsFollowTheFieldReference (phpunit)

#### Scenario: No source means a reference field
- GIVEN the school app declares no school source and the school field has no `$ref`
- WHEN a teacher chooses the whole school
- THEN the dialog asks for the school's reference

### Requirement: A NewsItem is authored per school, group or child, and tracks read receipts

A `newsItem` OpenRegister schema (register `portaliq`) MUST carry `title`,
`body`, a `target` object (`schoolRef?`, `groupRefs[]?`, `childRefs[]?` — at
least one MUST be present), `authorRef`, `status` (`draft`|`published`), and
an optional `photoRefs[]`. Staff MUST be able to create, update and publish a
news item scoped to the AUTHORING portal. A published item MUST be readable
by a guardian ONLY when the item's `target` intersects the guardian's own
resolved audience (school, group, OR child — matching ANY), resolved through
the audience source named in design.md. A draft item MUST be indistinguishable
from an absent one, exactly like an unpublished `page` (existing requirement,
same fail-closed shape). A guardian's read of a published, in-audience item
MUST be recorded as a read receipt exactly once per guardian, however many
times they read it (idempotent append, never a duplicate row).

#### Scenario: A group-targeted item reaches only that group's guardians

- GIVEN a published `newsItem` targeting one group
- WHEN a guardian whose resolved audience includes that group reads the feed
- THEN the item appears
- AND a guardian whose audience does not include that group, that school, or
  any of that item's targeted children never sees it, even though both
  guardians query the same endpoint
- @e2e exclude backend audience-scoping contract — covered by the PHPUnit
  audience-matcher suite over the fixture seam; no distinct portaliq UI ships
  a group picker in this change (staff authoring is a plain form)

#### Scenario: A draft item is indistinguishable from an absent one

- GIVEN a `newsItem` with `status: draft` targeting a guardian's own group
- WHEN that guardian reads the feed
- THEN the item is absent, byte-identical to a feed with no matching item at
  all
- @e2e exclude mirrors the existing `site-security.spec.ts` (S4) draft/absent
  invariant already proven for `page`; no new UI surface

#### Scenario: A second read of the same item does not duplicate the receipt

- GIVEN a guardian who has already read a published, in-audience `newsItem`
  once
- WHEN they read it again
- THEN the read-receipt store still contains exactly one entry for that
  guardian on that item
- @e2e exclude idempotency invariant — pinned by
  `NewsReadReceiptServiceTest::testASecondReadDoesNotDuplicateTheReceipt`; no
  UI surface distinguishes a first from a second read

### Requirement: A Newsletter composes existing news items with an archive

A `newsletter` schema MUST carry `title`, `itemRefs[]` (existing `newsItem`
ids), the same `target` shape as `newsItem`, `sentAt` (null until sent) and
`archived` (bool). Staff MUST be able to compose a newsletter from published
OR draft news items and send it, which stamps `sentAt` and leaves `archived:
false`; staff MAY archive a sent newsletter explicitly. A guardian's
newsletter archive MUST list only SENT newsletters whose `target` intersects
their own resolved audience, most recent `sentAt` first — the identical
audience-matching rule as `newsItem`, not a second implementation of it.

#### Scenario: A sent newsletter appears in the in-audience archive, ordered by send date

- GIVEN two sent newsletters targeting the same group, sent on different days
- WHEN a guardian in that group reads the archive
- THEN both appear, most recently sent first
- @e2e exclude backend ordering/scoping contract — covered by PHPUnit; no
  distinct UI beyond the existing list-rendering pattern

#### Scenario: An out-of-audience newsletter never appears in the archive

- GIVEN a sent newsletter targeting a group the guardian is not in
- WHEN that guardian reads the archive
- THEN it does not appear, using the same matcher as `newsItem` (asserted by
  calling the identical `NewsAudienceMatcher` in the same test)
- @e2e exclude backend scoping contract — no UI surface distinguishes this
  from an empty archive

### Requirement: A newsletter send is preceded by a recipient-count preflight

Before a newsletter is sent, staff MUST be able to call a preflight that
returns the EXACT count of guardians the resolved `target` reaches, computed
by the SAME audience-resolution method the send path itself uses — never a
separate estimate that could drift. Sending a newsletter whose resolved
audience is EMPTY MUST be rejected with a reason naming that the target
resolves to zero guardians, requiring staff to either broaden the target or
cancel. This is the Gibbon Messenger pattern (`gibbon/round1/pages/
Messenger.md`: "a live recipient-count preflight before send") and closes
the gap RosarioSIS's Portal Notes shows (`rosariosis/round1/journeys.md` J6:
no group/class column at all, so the only available target "over-notifies
every family").

#### Scenario: Staff sees the exact count before sending

- GIVEN a newsletter targeting one group with three guardians in it
- WHEN staff calls the preflight
- THEN the response reports exactly 3, and sending immediately afterwards
  reaches exactly those 3 guardians' archives
- @e2e exclude backend count/send-parity contract — pinned by
  `NewsletterPreflightServiceTest::testPreflightCountMatchesActualDeliveryAudience`;
  no distinct UI ships a send button with a live counter in this change

#### Scenario: Sending to an empty resolved audience is refused

- GIVEN a newsletter whose `target` resolves to zero guardians (e.g. a group
  with no children currently enrolled, per the audience source)
- WHEN staff attempts to send it
- THEN the send is refused with a machine-readable reason, and `sentAt`
  remains null
- @e2e exclude fail-closed refusal — pinned by PHPUnit; no UI surface

### Requirement: Photos in a news item are gated by the target child's photo consent

When a `newsItem` carries `photoRefs`, portaliq MUST check, for every
targeted child, whether photo consent is granted FOR THE `news` PURPOSE
(resolved through the same audience source, extended with a `photoConsent`
map keyed `{childRef: {purpose: granted}}` — findings 2.8 documents
schoolgids/website/nieuwsbrief/social media/Parro as distinct purposes; this
change enforces the one purpose its own schemas need and leaves the rest for
when the real per-purpose data ships). If ANY targeted child's `news`
consent is not granted, the item's `photoRefs` MUST be withheld from every
read of that item — the text still delivers — rather than the whole item
being blocked. An item targeting ONLY children with granted `news` consent
serves its photos unchanged. An unresolvable consent lookup (provider error,
absent child, absent purpose entry) MUST be treated as WITHHELD, never as
granted (ADR-005 fail-closed) — strengthening the nearest documented
competitor behaviour, Parnassys's per-purpose privacy preference "reviewed...
by the teacher" (findings 9.5), from a UI checklist into a server-enforced
gate.

#### Scenario: One withheld consent strips photos, text still delivers

- GIVEN a `newsItem` targeting two children, one with granted and one with
  withheld photo consent, carrying two `photoRefs`
- WHEN any guardian in its audience reads the item
- THEN the title and body are present and `photoRefs` is empty
- @e2e exclude server-side redaction contract — pinned by
  `NewsPhotoConsentGateTest::testAnyWithheldConsentStripsAllPhotos`; the
  redaction happens before the item leaves the server, so a browser
  assertion could only observe the absence, which is equally provable at the
  seam

#### Scenario: All-granted consent serves photos unchanged

- GIVEN a `newsItem` targeting only children with granted photo consent
- WHEN it is read
- THEN `photoRefs` is returned unchanged
- @e2e exclude same seam as above — the positive control

#### Scenario: An unresolvable consent lookup fails closed to withheld

- GIVEN a targeted child with no consent entry in the audience source
- WHEN the item is read
- THEN photos are withheld, exactly as an explicit refusal
- @e2e exclude fail-closed invariant — pinned by PHPUnit; no UI surface

### Requirement: The hero hands its portal to the block beside it and draws its search on the band

The site MUST hand the portal to a hero, and the hero MUST give it to the block beside its text,
after that block's authored props. A plain hero's search box MUST have no background of its own,
and its label MUST read the set's label weight and size, regular and 18px when the set names
none.

#### Scenario: The academy's course days fill themselves
- GIVEN the academy hero with `aside` `nlEventList` from the catalogue and no `portal` in its props
- WHEN the home page renders
- THEN the list reads the warmtepompacademie catalogue

#### Scenario: Esdoornveen's search on a white hero
- GIVEN the Esdoornveen plain hero with a search box
- WHEN the home page renders
- THEN no coloured strip stands behind the label

### Requirement: The language switch offers the portal's locales and the choice reaches the content

The site MUST hand the language switch the serving portal's own `locales`, never a placement's. A language the visitor picks MUST travel on the address as `lang` and MUST be sent as `locale` on every content read.

#### Scenario: a portal with two locales shows the switch
- GIVEN a portal whose `locales` are `["nl", "en"]`
- WHEN a page that places the language switch is shown
- THEN the switch renders a link for "Nederlands" and one for "English"
- AND the link for the language in effect is marked current
- @e2e exclude covered by tests/site-chrome.spec.mjs 'a designed header lists two or more portal languages before the search; one or none shows no switch' (node)

#### Scenario: a placement cannot add a language
- GIVEN a placement whose authored props name a locale the portal does not have
- WHEN the grid hands the switch its props
- THEN the switch offers only the portal's locales
- @e2e exclude covered by tests/language-nav.spec.mjs 'languageNavProps keeps the authored label and takes the languages from the portal only' (node)

#### Scenario: the chosen language reaches the content
- GIVEN a visitor opened the site with `?lang=en`
- WHEN the site loads the portal, its menus, its glossary and the page
- THEN each request carries `locale=en`
- AND a link inside the site keeps `lang=en`
- @e2e exclude covered by tests/language-nav.spec.mjs 'the chosen language reaches every content request' (node)

### Requirement: The publication blocks MUST serve a real publication register

`federatedSearch` and `publicationDetail` SHALL read the WOO publication
register, with facets and paging, rather than demo rows. A publication that
does not exist SHALL answer identically to one the caller may not see, so the
endpoint is not an existence oracle.

#### Scenario: Search returns real publications with facets

- **GIVEN** a portal whose search block is pointed at the publication register
- **WHEN** a visitor searches
- **THEN** results come from that register, facets reflect the matched set, and
  paging is exercised against a recorded row count rather than a fixture handful

#### Scenario: An absent publication reveals nothing

- **GIVEN** a publication id that does not exist
- **WHEN** an anonymous visitor requests its detail page
- **THEN** the response is indistinguishable from one for a publication the
  visitor may not see

### Requirement: The WOO public surface MUST be authored as portal content

The home, themes, search and publication surfaces SHALL exist as `page` rows on
a `portal`, with grid bodies composed only of blocks already in the public
catalogue, and navigation SHALL be a `menu` row. No new renderer and no new
block type may be introduced to express them.

#### Scenario: An editor changes the navigation without a deploy

- **GIVEN** the authored portal is serving
- **WHEN** an editor changes the menu row
- **THEN** the site navigation changes with no rebuild and no release

#### Scenario: Every block used is already in the catalogue

- **GIVEN** the authored pages
- **WHEN** their widget keys are compared against the public block catalogue
- **THEN** every key is present, and the comparison is asserted rather than
  reviewed by eye

### Requirement: The bundled auth and forms screens MUST NOT be reimplemented as content

Sign-in SHALL enter the existing OIDC edge (DigiD, eHerkenning, eIDAS). The
authenticated area SHALL resolve to the portal and its contribution aggregate.
Each bundled `/forms/*` route SHALL be expressed as a portal-contribution
action or recorded as out of scope with a stated reason.

#### Scenario: Sign-in uses the auth edge, not a bundled screen

- **GIVEN** a visitor on the authored portal
- **WHEN** they sign in
- **THEN** they enter the configured OIDC provider, and no bundled login,
  registration or password-reminder screen exists anywhere in the surface
- @e2e exclude covered by tests/woo-bundle-routes.spec.mjs 'sign-in enters the portal auth edge, and no bundled auth screen is a page' (node)

#### Scenario: No form route is dropped in silence

- **GIVEN** the set of `/forms/*` routes the bundle served
- **WHEN** the authored portal is compared against it
- **THEN** each route is either a contribution action or carries a written
  out-of-scope reason, and the check enumerates the set rather than sampling it

### Requirement: The authored portal MUST answer on the paths the bundle answered on

Every path the bundle served that carries a public surface SHALL resolve to the
authored portal, or redirect to where that surface now lives. No previously
served public path may silently 404.

#### Scenario: A previously served path still resolves

- **GIVEN** the enumerated set of public paths the bundle served
- **WHEN** each is requested against the authored portal
- **THEN** each renders or redirects, and none 404s

### Requirement: Parity MUST be demonstrated before the bundle is removed

An end-to-end test SHALL walk the authored portal's home, themes, search and a
publication detail and assert each renders its expected blocks with real
content. It SHALL fail, never skip, when the portal content is absent.

#### Scenario: Absent content fails the parity test

- **GIVEN** the authored portal content has not been provisioned
- **WHEN** the parity spec runs
- **THEN** it fails and names what is missing, rather than skipping

### Requirement: The vendored bundle MUST leave the repository

`build/woo/`, `BundledSiteController` and the `bundledSite#serve` and `bundledSite#servePath` routes SHALL be
removed once parity is demonstrated. Tests asserting the retired surface SHALL
be inverted rather than deleted, so a silent return of the bundle is caught.
The `/woo` and `/woo/{path}` addresses SHALL keep answering with a redirect to
the authored site, so a bookmarked link does not 404.

#### Scenario: The retired surface stays retired

- **GIVEN** the bundle has been removed
- **WHEN** the suite runs
- **THEN** a test asserts the bundle, its host and the `bundledSite` routes are
  gone, rather than having been deleted along with the surface
- @e2e exclude pinned by `tests/Unit/Controller/RetiredBundleControllerTest.php` and `tests/woo-bundle-routes.spec.mjs`, which read the repository, not a page

#### Scenario: A bookmarked bundle address lands on the authored site

- **GIVEN** the bundle has been removed
- **WHEN** a visitor opens any of the 47 paths the bundle answered under `/woo`
- **THEN** the answer is a 302 to the authored site of the portal named in
  `bundled_site_portal_woo`, or `open-publicaties` when none is named
- **AND** the query string is kept
- @e2e exclude pinned by `tests/Unit/Controller/RetiredBundleControllerTest.php`, which runs every recorded path

### Requirement: The sign-in card does not invite a signed-in visitor to sign in
The `nlSignIn` widget shown as a card MUST show its `intro` only to a visitor who is not signed in. To a signed-in visitor it MUST show `signedInIntro` when the placement wrote one, and no intro otherwise.

#### Scenario: A resident opens a publication
- GIVEN a card with the intro "Log in om deze publicatie in uw eigen dossier te bewaren." and no `signedInIntro`
- WHEN a signed-in visitor sees it
- THEN the card MUST show no intro, and its button MUST lead to the visitor's own area

#### Scenario: The page wrote a text for a signed-in visitor
- GIVEN a card with a `signedInIntro`
- WHEN a signed-in visitor sees it
- THEN the card MUST show that text instead of the intro

### Requirement: A page may give its aside a fixed width

A grid page body MAY declare `aside` with a `width` (160 to 640 pixels) and a `gap` (0 to 160, default 48). The site MUST draw such a run as a main column taking the rest of the width and an aside of that width: a run with a widget starting at the left edge narrower than the page, a widget ending at the right edge, and otherwise only full-width widgets. A full-width widget MUST span both columns. Any other run, a page without `aside`, and a phone-width screen MUST lay out as before.

#### Scenario: Zuiddrecht home aside has a fixed width
- GIVEN the Zuiddrecht Home declares `aside: {width: 340, gap: 56}`
- WHEN the page is drawn on a wide screen
- THEN "Mijn Zuiddrecht" and "Openbare informatie" are 340px wide beside the news, 56px apart

#### Scenario: A page without an aside
- GIVEN a grid page that declares no `aside`
- WHEN it is drawn
- THEN every run uses the 12-column grid as before

### Requirement: A page may name the room between its columns

A grid page body MAY declare `columnGap`, a whole number of pixels from 0 to 160. The site MUST then put that room between the columns of every run of the page's grid in place of the set's own gap; the rows MUST keep the set's gap, and a run drawn as a main column beside a fixed-width aside MUST keep the aside's gap. A value outside the range, or one that is no number, MUST be ignored, and a page without `columnGap` MUST lay out as before.

#### Scenario: MijnOverheid voorbeeld start page
- GIVEN the start page of MijnOverheid (voorbeeld) declares `columnGap: 40`
- WHEN it is drawn on a wide screen
- THEN "Aangesloten organisaties" and "Neem contact met ons op" stand 40px apart, as board rijkshuisstijl/PtStart draws them

#### Scenario: A page without a column gap
- GIVEN a grid page that declares no `columnGap`
- WHEN it is drawn
- THEN its columns keep the set's gap

### Requirement: The page answer carries the page's help text

The content API's page answer (`GET /api/content/page`) SHALL carry `helpText`: the page's help text, trimmed and capped
as the pages list serves it, or an empty string when the page has none.

#### Scenario: PtVotingRecord

- **GIVEN** the published page "Hoe stemden de raadsleden" with a help text
- **WHEN** the site asks for that page
- **THEN** the answer carries the help text, and the page shows "Hulp bij deze pagina"

### Requirement: A portal's minimum trust gates its content reads (REQ-CRG-004)

When a portal declares `authentication.minTrust` above `low`, every content read for that portal that is not marked public SHALL compare the session's trust with it before it reads a page, and SHALL refuse a caller without a session or with a lower trust. The refusal SHALL carry no page body.

#### Scenario: An anonymous caller on a DigiD portal
- **GIVEN** a portal with `minTrust: substantial` and a published page `/mijn-regelingen`
- **WHEN** a caller without a session requests that page through the content API
- **THEN** the answer is 401 `authentication_required` and carries no page body (a caller with a session below the floor gets 403 `insufficient_trust`)
- @e2e exclude covered by ContentControllerTest::testAnAnonymousCallerOnASubstantialPortalGetsNoPageBody and ::testASessionBelowTheTrustFloorIsRefusedAsForbidden (phpunit)

#### Scenario: A resident signed in at substantial
- **WHEN** a resident whose session trust is `substantial` requests the same page
- **THEN** the page is returned
- @e2e exclude covered by ContentControllerTest::testASessionExactlyAtTheTrustFloorReadsThePage and ::testASessionMeetingTheTrustFloorIsServed (phpunit)

#### Scenario: A portal that allows no anonymous mode serves no content
- **GIVEN** a portal whose `authentication.modes` allow no anonymous visit
- **WHEN** a caller without a session reads its menus, pages or contributions
- **THEN** each read answers 401 without content, while a public portal's reads
  answer 200 and its site read names its `authentication.modes`

### Requirement: The glossary and the contributed services are blocks an editor places (REQ-CRG-006)

The widget grid SHALL offer a `glossary` block and a `contributions` block that an editor places on any page. The host SHALL fetch the portal's own glossary terms, sorted alphabetically, for the glossary block, and the anonymous contributions aggregate for the contributions block. No route SHALL show either section unless a page places its block. A contributing app that fails SHALL leave the other entries of the contributions block in place.

#### Scenario: An editor adds the glossary to a page
- **GIVEN** a portal with the terms "Bestemmingsplan" and "Aanslag"
- **WHEN** an editor places the glossary block on the page `/begrippen` and publishes it
- **THEN** a visitor of `/begrippen` sees "Aanslag" before "Bestemmingsplan", and a page without the block shows no glossary
- Covered end to end by `tests/e2e/site-content.spec.ts` ("S1b: the glossary is reachable and rendered", anchored with `@e2e`); the order is pinned by `CmsReaderTest::testGlossaryTermsAreAlphabetical`.

#### Scenario: The home page lists the services
- **GIVEN** two apps that contribute public services, one of which throws
- **WHEN** a visitor opens a home page that places the contributions block
- **THEN** the block lists the services of the app that answered
- Covered end to end by `tests/e2e/site-content.spec.ts` ("S19: contributed surfaces reach the portal over the public contract", anchored with `@e2e`); a throwing contributor is `ContentControllerTest::testAThrowingRegistryDegradesToAnEmptyList` and the portal scope `ContentControllerTest::testContributionsAreAnonymousAndScopedToThePortal`.

### Requirement: Header, footer and legal menus follow one position field (REQ-CRG-007)

A portal's menu with `position` 0 SHALL render in the header. Every other menu SHALL render as a footer column, in position order. When the portal has two or more footer menus, the one with the highest position, at 2 or above, SHALL render as the legal strip under the footer instead. A portal with one footer menu SHALL keep it as a column. Each menu SHALL show one level of children, in their order.

#### Scenario: Three footer menus
- **GIVEN** menus at positions 0, 1, 2 and 3
- **WHEN** a page renders
- **THEN** the header shows menu 0, the footer shows menus 1 and 2 as columns, and menu 3 is the legal strip

#### Scenario: One footer menu
- **GIVEN** menus at positions 0 and 2
- **WHEN** a page renders
- **THEN** menu 2 is a footer column and there is no legal strip

### Requirement: The site fits a phone without scrolling sideways (REQ-CRG-008)

At a phone width of 360 pixels the site SHALL NOT scroll horizontally on any page, and the widgets of a grid row SHALL stack in one column instead of narrowing side by side.

#### Scenario: The home page on a phone
- **GIVEN** a home page with three widgets in one grid row
- **WHEN** a visitor opens it at 360 pixels wide
- **THEN** the page is no wider than the screen and the three widgets are stacked
- Covered end to end by `tests/e2e/site-accessibility.spec.ts` ("S16: a phone viewport does not scroll horizontally" and "S16b: grid widgets stack instead of squeezing on a phone", anchored with `@e2e`).

### Requirement: Publishing a page is the act that makes it public, and the editor is told so

A new page SHALL start as a draft. Publishing SHALL be the only act that makes a page readable at its portal's public address without signing in. Before it publishes, the Publish control in the page designer and in the site edit mode SHALL say that anyone can read the page without signing in, name the address it will be served at, and ask the editor to confirm. The page list SHALL show for each page whether anyone can read it or it is a draft. Taking a published page back to draft SHALL make its route answer exactly as a route that does not exist.

#### Scenario: An editor publishes a page and is told who can read it
- **GIVEN** a draft page `Afval en milieu` at `/afval` in the portal `Zuiddrecht`
- **WHEN** the editor chooses Publish
- **THEN** a confirmation says "Iedereen kan deze pagina lezen, zonder in te loggen" and names the page's public address
- **AND** after the editor confirms, a visitor who is not signed in reads the page at `/afval`
- **AND** the page list shows `Afval en milieu` as public

#### Scenario: An editor who does not confirm leaves the page private
- **GIVEN** the same draft page
- **WHEN** the editor chooses Publish and then cancels the confirmation
- **THEN** the page stays a draft and `/afval` answers as a route that does not exist

#### Scenario: An editor takes a public page back
- **GIVEN** the published page `Afval en milieu`
- **WHEN** the editor takes it back to draft
- **THEN** `/afval` answers with the same status and body as a route that never existed
- **AND** the page list shows it as a draft

### Requirement: A pupil may answer an event for herself, with the number of seats

An `event` MAY allow answers by the learner herself and MAY ask for seats. A signed-in pupil in the event's audience MUST then be able to answer for herself; one answer MUST exist per child per event, whether a guardian or the pupil gave it. With seats asked, an answer MUST carry 1 to the event's maximum per answer, the event MUST count the seats taken, and an answer that would pass the event's capacity MUST be refused in words. After the sign-up deadline answers MUST be refused.

#### Scenario: Noor comes with her father
- **GIVEN** the information evening of 3 November allows pupils to answer and asks seats, capacity 300
- **WHEN** Noor answers yes with 2 seats
- **THEN** one answer exists for Noor with 2 seats, and the seats taken rise by 2
- @e2e exclude covered by EventRsvpServiceTest::testALearnerAnswersForHerselfOnlyWhenTheEventAllowsIt (phpunit)

#### Scenario: Her father answers afterwards
- **GIVEN** Noor answered yes with 2 seats
- **WHEN** Erik answers yes with 3 seats for Noor
- **THEN** still one answer exists for Noor, now 3 seats
- @e2e exclude upsert asserted in PHPUnit

### Requirement: A news item may carry the sign-up of its event

A `newsItem` MAY reference an event; the article MUST then show the event's when, where, for whom and deadline as facts and a sign-up card, and a visitor who is not signed in MUST see a sign-in button that returns to the article.

#### Scenario: Signed out
- **GIVEN** the article about the information evening
- **WHEN** an anonymous visitor reads it
- **THEN** the card reads "Je logt eerst in bij Mijn Vaartveld" with a sign-in button
- @e2e exclude covered by tests/site-news-event.spec.mjs 'signed out, the article shows the facts and asks the visitor to sign in first' (node)

### Requirement: A pupil's own school and groups decide which events reach her

A signed-in pupil who reaches nothing as a guardian MUST read the published events of her own school and groups, which the school app declares in its student contribution as `learnerAudience` (a `school` and a `groups` collection, each with its reference field). Only the event feed and the event read MUST use this audience; she MUST NOT reach an event targeted at one child.

#### Scenario: Noor reads her school's evening
- **GIVEN** Noor is signed in as a pupil and learniq declares her school and groups under `learnerAudience`
- **AND** the information evening is published for her school
- **WHEN** she opens the event feed
- **THEN** the evening is listed and she may answer it for herself
- @e2e exclude covered by EventFeedReaderTest::testAPupilWithNoGuardianAudienceReadsHerOwnSchoolsEvents (phpunit)

#### Scenario: Another school's event stays out
- **GIVEN** an event published for another school
- **WHEN** Noor opens the event feed or asks for that event
- **THEN** it is not listed and the event read answers nothing
- @e2e exclude covered by EventFeedReaderTest::testAPupilWithNoGuardianAudienceReadsHerOwnSchoolsEvents (phpunit)

#### Scenario: Her guardians' group threads stay theirs
- **GIVEN** Noor reads her school's events through her own audience
- **WHEN** she opens a group message thread of her group's guardians
- **THEN** she is no participant: news, activities and group threads keep the guardian's audience
- @e2e exclude asserted in PHPUnit (`EventFeedReaderTest::testAGuardiansAudienceDoesNotAskForTheLearnersOne`; the thread guard reads `GuardianAudienceFixtureReader` unchanged)

### Requirement: A hero may hold a list or a photo beside its text

A hero block MAY declare `aside` (`widgetKey` one of `nlEventList`, `nlLinkList`, `nlNewsList`,
and its `props`) or `asideImage` (`src` on this site or `https:` with `alt`, or `label`). With one
of them the band MUST show the text in one column and the aside beside it, and one column on a
narrow screen. Any other widget key and any other address MUST be ignored. Without an aside the
hero MUST lay out as before.

#### Scenario: The academy's next course days
- GIVEN the Warmtepompacademie hero with `aside` `nlEventList` "Eerstvolgende cursusdagen"
- WHEN the home page renders on a desktop
- THEN the course days stand in a card beside the hero text

#### Scenario: Esdoornveen's photo
- GIVEN the Esdoornveen hero with `asideImage` and an alternative text
- WHEN the home page renders
- THEN the photo stands beside the text, with that alternative text

#### Scenario: Not a band, not a script
- GIVEN an `aside` naming `hero`, or an `asideImage` with a `javascript:` address
- WHEN the hero renders
- THEN nothing is drawn beside the text

### Requirement: The catalogue block reads like the search boards

The catalogue block MUST let a facet be chosen from checkboxes (default), radios or a menu, one value
at a time for the last two; MAY keep the field's label for screen readers only; MAY put the field in
the column beside the results; MAY draw a card in the `meta` style (no kind label above the title, the
first fact as a label under the summary). A card with a link MUST end in a chevron. The current page
MUST show filled in the primary colour, the other pages outlined.

#### Scenario: "Nieuws en documenten" on De Wilgenboom
- GIVEN the block with `kindFacet: "Soort"`, `audienceFacet: "Voor wie"`, `facetDisplay: {"Voor wie": "radio"}` and `labelHidden: true`
- WHEN a visitor searches "ouderavond"
- THEN "Filters" shows "Soort" as checkboxes and "Voor wie" as radios
- AND the field has no visible label, and each linked result ends in a chevron

#### Scenario: "Opleidingen" on Esdoornveen
@e2e exclude Render check in node: tests/site-look/catalogue-boards.spec.mjs
- GIVEN the block with `cardStyle: "meta"` and a programme with meta "Niveau 4", "BOL of BBL", "4 jaar"
- WHEN it renders
- THEN no "Opleiding" label stands above the title, and "Niveau 4" shows as a label before "BOL of BBL · 4 jaar" under the summary

#### Scenario: "Cursusaanbod" on the Warmtepompacademie
- GIVEN the block with `searchPlacement: "rail"` and `display: "dated"`
- WHEN it renders
- THEN the field and a magnifier button stand above the facets, and no fact repeats above a course title

### Requirement: A page block may read an app's public index, with options the app declares

The `nlEventList` block MAY declare a `source` naming an app, an index kind, categories and a limit or range; a new `nlPublicTable` block MAY declare a `source` with an app, an index kind, filters and columns. Portaliq MUST fill both from that app's public index for the portal, MUST offer in the editor only the kinds, categories, filters and columns the app declares, and MUST NOT let an editor change the data. A filter value `visitor` MUST resolve from a signed-in visitor's own record and MUST stay empty for an anonymous visitor.

#### Scenario: Toetsrooster 4 havo
- **GIVEN** an editor placed `nlPublicTable` with learniq's test schedule, filter 4 havo and toetsweek 1, columns day, time, subject, room
- **WHEN** a visitor opens the page
- **THEN** the table lists the 4 havo tests of 9 to 13 November, and a sitting moved by the roostermaker shows its new day after the index refreshes

#### Scenario: Holidays and days off only
- **GIVEN** a calendar block with categories holiday and day off, "dit schooljaar"
- **WHEN** a visitor opens "Schooltijden en vakanties"
- **THEN** it lists the school's holidays and study days, not its activities
- @e2e exclude as above

### Requirement: The site MUST link the theme app's public bridge before a resolved token set (REQ-STB-001)

When the serving portal's theme resolves to a token set, the site MUST link the theme app's `css/public-bridge.css` directly before that set. The bridge MUST load after the vendored NLDS sheets and `css/site-theme.css`, so a vendored `:root` default cannot override it. When no set resolves, the site MUST NOT link the bridge. When the installed theme app has no `css/public-bridge.css`, the site MUST NOT emit a link for it.

#### Scenario: A Den Haag portal wears Den Haag colours
- GIVEN a portal whose `theme` is `denhaag`
- AND the `denhaag` set declares `--nldesign-color-primary` and no `--utrecht-*` token
- WHEN a visitor opens the portal's home page
- THEN the computed `--utrecht-document-color` equals the set's `--nldesign-color-text`
- AND the header bar's computed background is not the vendored white

#### Scenario: The bridge sits between the vendored sheets and the set
- GIVEN a portal on a resolvable set
- WHEN the site template renders
- THEN `public-bridge.css` is linked after `nlds-app.css` and `site-theme.css`
- AND it is linked directly before the set's stylesheet

#### Scenario: A set with its own component roles keeps them
- GIVEN a portal on the `vng` set, which declares `--utrecht-*` roles
- WHEN the site renders with the bridge linked
- THEN each `--utrecht-*` role the set declares computes to the set's value

#### Scenario: No theme, no bridge
- GIVEN a portal whose theme names no catalogued set
- WHEN the site template renders
- THEN neither a token set nor `public-bridge.css` is linked

#### Scenario: A theme app without the bridge file
- GIVEN the installed theme app has no `css/public-bridge.css`
- WHEN a portal on a resolvable set renders
- THEN the set is linked and no link to `public-bridge.css` is emitted
- @e2e exclude covered by PortalThemeResolverTest::testNoBridgeWithoutAThemeApp (phpunit)

### Requirement: The site MUST link the faces the theme app bundles (REQ-STB-002)

When the serving portal's theme resolves to a set and the installed theme app ships `css/fonts.css`, the site MUST link that stylesheet from the theme app, so a family the set names through `--nldesign-font-family` is declared on the page. It MUST be linked after this app's own font stylesheets and before the theme app's uploaded-font stylesheet and the token set. It MUST NOT be linked when the theme app ships no such file or when no set resolves. The stylesheet and the font files it names MUST be readable by a signed-out visitor.

#### Scenario: The example gemeente is drawn in Source Sans 3
- GIVEN a portal on the example gemeente set, which names "Source Sans 3"
- AND the theme app ships `css/fonts.css` declaring Source Sans 3 with `fonts/source-sans-3-latin-*.woff2`
- WHEN a signed-out visitor opens the portal's home page
- THEN the theme app's `css/fonts.css` is linked
- AND headings and body text render in Source Sans 3, not the fallback

#### Scenario: Order of the font stylesheets
- GIVEN a portal on a resolvable set whose theme app ships `css/fonts.css`
- WHEN the site template renders
- THEN `fonts.css` is linked after `nlds-fonts.css` and before the uploaded-font stylesheet and the set

#### Scenario: No bundled faces, no link
- GIVEN the installed theme app has no `css/fonts.css`, or the portal's theme does not resolve
- WHEN the site template renders
- THEN no link to the theme app's `css/fonts.css` is emitted

### Requirement: The product measures its own pages on this instance (REQ-SAS-001)

The portal admin SHALL offer "Measure accessibility". It SHALL load the portal's home page, search
page, one publication page, the not-found page and every page the administrator added to the list,
each in a frame in the administrator's browser, run axe-core with the tags wcag2a, wcag2aa, wcag21a,
wcag21aa and wcag22aa on the site root, and post the result to POST
`/api/portals/{portal}/accessibility/measurements`. The server SHALL store an
`accessibilityMeasurement` with `portal`, `measuredAt`, `measuredBy`, `axeVersion`, `tags`, `theme`,
and per page `{url, measured: bool, reason?, violations: list<{rule, impact, nodes, helpUrl}>}`. A
page that could not be loaded or framed SHALL be stored with `measured: false` and the reason, and
SHALL NOT count as passing. axe-core SHALL load as a lazy admin chunk and SHALL NOT enter the site
entry.

#### Scenario: A run is stored with its evidence
- **GIVEN** an administrator on a portal using theme "vng"
- **WHEN** they run "Measure accessibility"
- **THEN** one measurement SHALL be stored with the axe version, the five tags, theme "vng" and a row per page
- @e2e exclude covered by AccessibilityControllerTest::testARunIsStoredWithItsEvidence (phpunit)

#### Scenario: A page that cannot be framed is not a pass
- **GIVEN** a page that refuses to be framed
- **WHEN** the measurement runs
- **THEN** that page SHALL be stored with `measured: false` and the reason, and the statement SHALL list it as not measured

### Requirement: Each portal publishes a statement in the national model (REQ-SAS-002)

Each portal SHALL serve a public page at `/toegankelijkheid`, linked from the site footer, with the
sections of the national model: the organisation and the website, the status, the evidence, the
known issues, and how to report a barrier. The known issues SHALL be generated from the latest
measurement: per violated rule, a plain-language sentence, the impact and the number of pages. The
page SHALL show the date of the measurement it rests on and SHALL be regenerated when a new
measurement is stored. When the administrator recorded the register URL, the page SHALL link to it.
A portal that publishes its own page at `/toegankelijkheid` SHALL show that authored page on the
route instead; every portal without one SHALL keep the generated statement.

#### Scenario: The statement follows the measurement
- **GIVEN** a measurement with a `color-contrast` violation of impact serious on two pages
- **WHEN** an anonymous visitor opens `/toegankelijkheid`
- **THEN** the known issues SHALL name insufficient colour contrast, serious, on two pages, and the measurement date
- @e2e exclude covered by tests/site-accessibility-statement.spec.mjs 'the statement follows the measurement and lists the measurement date' (node)

#### Scenario: A newer measurement updates it
- **GIVEN** the statement above
- **WHEN** a new measurement without violations is stored
- **THEN** the statement SHALL no longer list the contrast issue and SHALL show the new date

#### Scenario: An authored page takes the route
- **GIVEN** a portal whose site publishes a page "Toegankelijkheidsverklaring" at `/toegankelijkheid`
- **WHEN** a visitor opens `/toegankelijkheid`
- **THEN** the site SHALL show that page with its own title and breadcrumb
- **AND** on a portal without such a page the generated statement SHALL show
- @e2e exclude covered by tests/site-accessibility-statement.spec.mjs 'an authored page at /toegankelijkheid takes the route; without one the statement shows' (node)

### Requirement: The status never goes beyond the evidence (REQ-SAS-003)

The statement's status SHALL be A or B only when the administrator recorded an audit with party,
date, report link and result, and the status SHALL then be the audit's result. Without an audit, the
status SHALL be at most C, and the statement SHALL say that the product's automated measurement does
not establish compliance. An audit older than three years SHALL NOT support A or B, and the admin
SHALL say so.

#### Scenario: No audit, no full compliance claim
- **GIVEN** a measurement with no violations and no audit recorded
- **WHEN** the statement is generated
- **THEN** the status SHALL NOT be A or B, and the statement SHALL say an automated check does not establish compliance

#### Scenario: An audit supports B
- **GIVEN** an audit recorded on 2026-06-01 by an independent party with result B and a report link
- **WHEN** the statement is generated
- **THEN** the status SHALL be B and the evidence SHALL name the party, the date and the report
- @e2e exclude covered by AccessibilityStatementTest::testAnAuditSupportsB (phpunit)

### Requirement: The portal's favicon, logo and hero image come from the media library (REQ-PIA-001)

`#portal` SHALL declare `favicon` and `heroImage` as references to a `media` object of the same
portal, and `logo` SHALL accept a `media` reference as well as the existing URL. The portal settings
form SHALL let an administrator pick each from the media library or upload an image into it. A
favicon SHALL be a PNG, SVG or ICO; anything else SHALL be refused with the accepted types named. A
media reference that belongs to another portal SHALL be refused.

#### Scenario: An administrator sets the three images
- **GIVEN** an administrator on the portal settings form
- **WHEN** they upload a favicon, pick a logo and pick a hero image from the media library, and save
- **THEN** `#portal.favicon`, `#portal.logo` and `#portal.heroImage` SHALL each reference a `media` object of that portal

#### Scenario: A JPEG is not a favicon
- **GIVEN** the favicon picker
- **WHEN** the administrator uploads a JPEG
- **THEN** it SHALL be refused, naming PNG, SVG and ICO
- @e2e exclude covered by PortalImageChoiceTest::testAJpegFaviconIsRefused (phpunit)

### Requirement: The site head and the hero use the portal's images (REQ-PIA-002)

`templates/site.php` SHALL emit `<link rel="icon">` from `#portal.favicon`, then `#portal.logo`,
then the theme's icon, then portaliq's own mark, the first that resolves. The URL SHALL be a public
media URL that answers without a session. The hero block SHALL use `#portal.heroImage` when its own
background image is empty.

#### Scenario: The favicon is the portal's own
- **GIVEN** a portal with a favicon and a different logo
- **WHEN** an anonymous visitor loads any site page
- **THEN** the head SHALL carry one `<link rel="icon">` pointing at the favicon's public URL, which answers 200 without a session

#### Scenario: A hero without its own image uses the portal's
- **GIVEN** a home page hero block with no background image, and a portal hero image
- **WHEN** the page renders
- **THEN** the hero SHALL show the portal's hero image
- @e2e exclude covered by tests/site-shell-blocks.spec.mjs 'a hero without its own image uses the portal's' (node)

### Requirement: The portal names its organisation type from TOOI (REQ-PIA-003)

`#portal` SHALL declare `organisationType` (a TOOI organisation type URI) and
`organisationTypeLabel`. The settings form SHALL offer the concepts of the TOOI organisation type
scheme from OpenRegister's concept register and SHALL store the URI and the label picked. When the
scheme is not in the concept register, the picker SHALL say so and offer nothing, and no free text
SHALL be accepted. The site SHALL use the label wherever it names the organisation's kind: the
signed-in area's "Van ..." line (with the Dutch article of the label: "het" for waterschap and
ministerie, "de" otherwise), the footer, and `<meta name="DCTERMS.creator">`. A portal without an
organisation type SHALL say "Van de organisatie".

#### Scenario: A water authority is not called a municipality
- **GIVEN** a portal with `organisationType` the TOOI concept for waterschap and label "waterschap"
- **WHEN** a signed-in resident opens a message from the organisation
- **THEN** it SHALL read "Van het waterschap" and nowhere "Van de gemeente"
- @e2e exclude covered by tests/mijn-components.spec.mjs 'a water authority is not called a municipality' (node)

#### Scenario: No type set
- **GIVEN** a portal without an organisation type
- **WHEN** the same message is opened
- **THEN** it SHALL read "Van de organisatie"
- @e2e exclude covered by tests/mijn-components.spec.mjs 'no type reads van de organisatie' (node)

### Requirement: An editor MUST be able to manage content without the API

Portaliq SHALL provide admin surfaces to create, edit and publish `website`,
`menu`, `page` and `glossaryTerm` objects, built on the shared manifest-driven
admin components rather than hand-rolled views.

#### Scenario: A site is created and published end to end
@e2e tests/e2e/cms-admin.spec.ts "a site is checked, published, served and rendered"

- **GIVEN** an administrator with no API client
- **WHEN** they create a website, a menu, a markdown page and a glossary term
  through the UI and publish them
- **THEN** the public content API serves them and the site renders

#### Scenario: The surfaces are the shared components
@e2e tests/e2e/cms-admin.spec.ts "the four content surfaces are the shared index pages"

- **WHEN** the admin views are inspected
- **THEN** they use the existing index/detail components over OpenRegister
  objects, and no parallel object store is introduced

### Requirement: Publishing MUST refuse content that would render broken

Publishing SHALL validate that every menu item's in-site link resolves to a
page on the same website, and that a published website has a page at `/`.

#### Scenario: A menu item pointing at nothing is refused

- **GIVEN** a menu item linking to an in-site route with no page
- **WHEN** the menu is published
- **THEN** it is refused, naming the route
- **AND** this is the exact defect the rig produced: `/begrippen` sat in the
  menu with no page behind it, and the only symptom was a console 404 on a
  page that otherwise looked correct
- @e2e exclude covered by CmsPublishValidatorTest::testAMenuItemPointingAtNoPageIsRefusedNamingTheRoute (phpunit)

#### Scenario: A drafted target is distinguished from a missing one

- **GIVEN** a menu item pointing at a page that exists but is still a draft
- **WHEN** the menu is published
- **THEN** the editor is warned rather than blocked — an editorial workflow
  routinely links to something not yet released, and refusing it would make
  the validation the obstacle instead of the guard
- @e2e exclude covered by CmsPublishValidatorTest::testAMenuItemPointingAtADraftPageOnlyWarns and ::testAMenuItemPointingAtNoPageIsRefusedNamingTheRoute (phpunit)

#### Scenario: A site with no root page is refused

- **GIVEN** a website with no published page at `/`
- **WHEN** it is published
- **THEN** it is refused
- **AND** this prevents a site that 404s on its own front door, which
  `open-venray` currently does
- @e2e exclude covered by CmsPublishValidatorTest::testAPortalWithNoPublishedPageAtTheRootIsRefused (phpunit)

#### Scenario: Duplicate routes within a site are refused
@e2e exclude covered by PageRouteClaimTest and PageRouteGuardListenerTest

- **GIVEN** two pages on one website with the same route
- **WHEN** the second is saved
- **THEN** it is refused

### Requirement: Domain verification MUST be triggerable from the UI

The admin surface SHALL show the TXT record a tenant must publish, and allow
verification to be run and re-run.

#### Scenario: The record to publish is shown
@e2e tests/e2e/cms-admin.spec.ts "a pending domain shows its record, and the check runs again without re-adding it"

- **GIVEN** a pending domain
- **WHEN** the administrator views it
- **THEN** the exact record name and value are shown, copyable

#### Scenario: Verification can be retried
@e2e tests/e2e/cms-admin.spec.ts "a pending domain shows its record, and the check runs again without re-adding it"

- **GIVEN** a verification that failed because DNS had not propagated
- **WHEN** it is run again later
- **THEN** it succeeds without re-adding the domain

### Requirement: A site's theme MUST change its rendered appearance

The renderer SHALL load the token set for the resolved site's themiq theme.
Two sites referencing different themes SHALL render visibly differently.

#### Scenario: Two themed sites compute different colours
@e2e tests/e2e/site-theme.spec.ts "two sites on different themes compute different colours for the same element"

- **GIVEN** two websites referencing different themiq themes
- **WHEN** each is rendered and the SAME element is inspected
- **THEN** its computed colour differs between them
- **AND** the assertion is on the COMPUTED value, not on the class name, the
  presence of a token file, or the API's theme string — all three of those
  already pass while the sites render identically

#### Scenario: The token actually resolves
@e2e tests/e2e/site-theme.spec.ts "a theme token resolves, and not to the component fallback"

- **GIVEN** a rendered themed page
- **WHEN** a theme token is read from the root element
- **THEN** it has a value
- **AND** it is not the component's own hard-coded fallback

#### Scenario: Only the active theme is loaded
@e2e tests/e2e/site-theme.spec.ts "only the active theme's token set is fetched"

- **GIVEN** a site rendering under one theme
- **WHEN** the stylesheets it transferred are inspected
- **THEN** no other site's token set was fetched

### Requirement: An unresolvable theme MUST be obvious, not silently default

A site whose theme reference does not resolve SHALL report the failure and
SHALL NOT fall back to a plausible-looking default.

#### Scenario: A missing theme names itself
@e2e exclude the name is in the server log; covered by PortalThemeResolverTest::testAThemeThatDoesNotResolveIsReportedByName

- **GIVEN** a website referencing a theme that does not exist
- **WHEN** it is served
- **THEN** the failure names the missing theme

#### Scenario: The unstyled state is visibly unstyled
@e2e tests/e2e/site-theme.spec.ts "a theme that does not resolve leaves the page visibly unthemed"

- **GIVEN** a site whose token set fails to load
- **WHEN** it renders
- **THEN** it does not present as a correctly-branded page
- **AND** this is the point: a page that quietly falls back to reasonable
  colours is never reported, which is how the defect this change fixes
  survived being looked at

### Requirement: Markup MUST carry NL Design component classes

Rendered components SHALL emit NL Design component classes. A React
design-system package SHALL NOT be introduced.

#### Scenario: The rendered DOM carries the classes
@e2e tests/e2e/site-theme.spec.ts "the rendered heading, links, paragraphs and table carry NL Design classes"

- **GIVEN** a rendered page under an active theme
- **WHEN** its markup is inspected
- **THEN** NL Design component classes are present on the heading, links,
  paragraphs and table
- **AND** the count is greater than zero — it is currently exactly zero

#### Scenario: No React design-system dependency appears
@e2e exclude a dependency-set property with no UI surface

- **GIVEN** the dependency set after this change
- **THEN** it contains no `*-react` design-system package

### Requirement: Portaliq MUST declare its dependency on themiq

`appinfo/info.xml` SHALL declare the theming app as a dependency, and a
missing install SHALL be reported rather than rendered around.

#### Scenario: The dependency is declared
@e2e exclude app-info.xsd cannot declare an app dependency; appinfo/info.xml names thematiq in its dependencies comment (decision 25 Nov 2026)

- **WHEN** `appinfo/info.xml` is inspected
- **THEN** it names the theming app

#### Scenario: A missing theming app is reported
@e2e exclude the report is a server log line; covered by PortalThemeResolverTest::testAMissingThemeAppIsNamedAsTheCause

- **GIVEN** an installation without it
- **WHEN** a website is served
- **THEN** the failure names the missing dependency

### Requirement: The public site meets WCAG 2.1 AA on every page state it serves (REQ-PWA-001)

Every page state the site serves an anonymous visitor SHALL pass axe-core (wcag2a, wcag2aa, wcag21a, wcag21aa) with no serious or critical violation, at least on a widget grid page, a markdown page, the not-found page, the search page with results and facets, and a publication detail page. Every control SHALL work by keyboard alone with a visible focus indicator, and at 320 CSS pixels wide no page SHALL scroll horizontally outside a table's own scroll container.

#### Scenario: The search page with facets
- **GIVEN** a portal whose search page shows results from two catalogues with facet checkboxes and a sort select
- **WHEN** axe-core checks the page against the WCAG 2.1 AA tags
- **THEN** it reports no serious or critical violation
- e2e: `tests/e2e/site-accessibility.spec.ts`

#### Scenario: A publication by keyboard
- **GIVEN** a visitor using only the keyboard on a publication detail page
- **WHEN** they tab through it
- **THEN** each link and download gets a visible focus and opens with Enter
- e2e: `tests/e2e/site-accessibility.spec.ts`

### Requirement: A page can show the organisation's locations on a map (REQ-SLM-001)

The site SHALL offer a block that lists authored places, numbered in the order authored, each with its name and, when given, address, opening hours, a route link and its own links, beside a map that marks each place with a coordinate by the same number. With places of two or more kinds the block SHALL offer a chip per kind and one for all, and the list and the markers SHALL show only the chosen kind. Each marker SHALL carry the place's name, and the map SHALL say under it that it is a sketch, not real map data. A place with opening hours per weekday SHALL say whether it is open now and until when. The map SHALL request nothing from another site. A link that is not a site path, http(s), mailto or tel address SHALL be left out.

#### Scenario: Three places of the municipality
@e2e tests/e2e/site-location-map.spec.ts "Three places of the municipality, and the Afval chip narrows list and map"
- **GIVEN** the Locaties page with the Stadskantoor, the Milieustraat and the Bibliotheek
- **THEN** the heading reads "3 locaties" and the map shows markers 1, 2 and 3
- **WHEN** the visitor chooses the chip "Afval"
- **THEN** only the Milieustraat is listed and marked

#### Scenario: A place says whether it is open now
@e2e tests/e2e/site-location-map.spec.ts "A place says whether it is open now"
- **GIVEN** the Stadskantoor with hours Monday to Friday 8.30 to 17.00
- **WHEN** a visitor opens the page on a Monday at 10.15
- **THEN** the Stadskantoor's card reads "Nu open tot 17:00 uur"
- **AND** on a Sunday it reads "Nu gesloten"

### Requirement: A portal's side cards read as drawn (REQ-PND-002)

The side cards of a portal's page SHALL read as cards: the domain card SHALL list each domain (the first in bold), the certificate of the verified domain and the portal's languages in words ("Nederlands", not "nl"); the theme card SHALL show a swatch, the theme's name and a link to the themes; the status card SHALL show the state as a pill, when the portal last changed and how many of its pages wait to be published; the administrators card SHALL list each person with their initials, name and role.

#### Scenario: the side cards of Gemeente Zuiddrecht
- **GIVEN** the portal Gemeente Zuiddrecht in Dutch, with locale `nl` and chief editor Pieter Jansen
- **WHEN** Pieter opens the portal
- **THEN** the domain card reads Taal "Nederlands"
- **AND** the administrators card reads "PJ Pieter Jansen, Hoofdredacteur"

### Requirement: A catalogue block searches and filters the portal's public catalogue

A page MAY hold an `nlCatalogue` widget with `heading`, `intro`, `types`, `display` (`cards` or `dated`), `pageSize`, `sort`, `countLabel`, `searchLabel`, `placeholder`, `showSearch` and `newsRoute`. It MUST start with the words the header search put on the address (`_search`), ask the server for each search, facet choice, sort and page, and draw only what the server sends: a labelled search field, the facets as checkboxes with their counts and a way to clear them, the count ("18 resultaten voor "toetsweek""), each result with its kind, date, meta, title (a link where the item has one; a news item links to `newsRoute/<id>`), summary and note, and the pages. A read that fails MUST say search is unavailable, never "nothing found".

#### Scenario: Searching from the header
- GIVEN a visitor typed "toetsweek" in the header search
- WHEN the page with the catalogue block opens
- THEN the block asks the server for "toetsweek" and shows its count

### Requirement: A dated list may fill itself from the catalogue

An `nlEventList` widget MAY declare `source: {types: [...]}`. It MUST then show the catalogue's upcoming dated items of those types, earliest first, instead of its authored items; when the read fails the authored items stay.

#### Scenario: The academys course days fill from the catalogue
- GIVEN an `nlEventList` with `source: {types: ["course"]}`
- WHEN the home page opens
- THEN the list shows the courses still to come with their first day

### Requirement: Every NL Design System component MUST be placeable or carry a reason (REQ-SNW-010)

For each of the 101 components listed on nldesignsystem.nl on 2026-10-02, the site MUST offer a standalone widget, a field type inside the form widget, or a recorded reason why not (part of another widget, inline in text, page shell, not offered). The record MUST live beside the widget registry so a test can count it. A widget MUST render the component's NL Design System class structure and import that component's CSS package where one exists. Where none exists, the widget MUST style itself from `--utrecht-*` tokens only.

#### Scenario: The count adds up
- GIVEN the widget registry and its record of reasons
- WHEN the coverage test runs
- THEN each of the 101 components has exactly one placement
- @e2e exclude covered by tests/widget-registry.spec.mjs 'each of the 101 components has exactly one placement' (node)

#### Scenario: A component without upstream CSS uses tokens only
- GIVEN the Progress Bar widget, for which NL Design System publishes no CSS
- WHEN its stylesheet is checked
- THEN every colour in it is a `var(--utrecht-...)` reference
- @e2e exclude covered by tests/widget-tokens.spec.mjs 'no widget stylesheet names a colour of its own' and 'a token fallback is another token or a system colour, never a literal' (node)

### Requirement: New widgets MUST stay out of the site entry and off the dashboard keys (REQ-SNW-011)

Every widget added by this change MUST load on demand, with its CSS in its own chunk. The site entry MUST contain no module of these widgets, and `npm run build:site` MUST stay within the budget in `webpack.site.js`. A new widget key MUST NOT equal a key of the shared dashboard widget registry. A key MUST render at a public origin if and only if it is in the public widget map.

#### Scenario: A table key does not reach the dashboard table
- GIVEN the shared registry has a non-public `table` widget
- WHEN the NL Design System table widget is added
- THEN its key is `nlTable`
- AND `table` still renders as a placeholder on a public page

#### Scenario: The entry does not grow
- GIVEN the site built after any wave of this change
- WHEN the build reports its entry chunk
- THEN no module under `src/site/widgets/` is in it

### Requirement: A Mijn omgeving widget MUST show only the visitor's own data (REQ-SNW-012)

A widget in the Mijn omgeving group MUST read only the signed-in visitor's data, through the same scoped reads the signed-in pages use. A placement MUST NOT be able to name another subject, widen a scope or point at an arbitrary endpoint. For a signed-out visitor it MUST show a sign-in prompt and fetch nothing.

#### Scenario: A case list on a CMS page, signed out
- GIVEN a CMS page with an `nlCases` widget
- WHEN a signed-out visitor opens it
- THEN the widget shows a sign-in prompt and sends no case request
- @e2e exclude covered by tests/mijn-widgets.spec.mjs 'signed out, a case list on a CMS page shows a sign-in prompt and sends no case request' (node)

### Requirement: The language switch renders and the chosen language reaches the content (REQ-SNW-013)

The site shell SHALL hand `#portal.locales` to every `nlLanguageNav` placement after the authored
props, so the switch renders whenever the portal serves more than one locale and an author cannot
add a locale the portal does not serve. Every content read the site makes (`contentApi.js`) SHALL
send the chosen locale as `locale`, and site links SHALL keep it. A page without a translation in the
chosen locale SHALL render in the portal's default locale and SHALL say so.

#### Scenario: A visitor reads the portal in English
- **GIVEN** a portal with locales `nl` and `en`, and a page with an English translation
- **WHEN** a visitor chooses English in the language switch
- **THEN** the page SHALL render its English text, and the next page they open SHALL also be read with `locale=en`

#### Scenario: The switch offers only the portal's languages
- **GIVEN** a portal with locales `nl` and `en`, and an `nlLanguageNav` placement whose props list `de`
- **WHEN** the page renders
- **THEN** the switch SHALL offer Nederlands and English and not Deutsch

### Requirement: Every surface the site paints MUST read a theme token (REQ-PTB-001)

The site SHALL link its own `css/site-theme.css` after the vendored sheets, then
thematiq's public bridge, then the portal's token set and its ancestors, in that
order (the bridge link is REQ-STB-001 of `site-links-the-theme-bridge`). Every colour a
portaliq stylesheet declares SHALL be a `var()` whose last fallback is another
token or a CSS keyword (`inherit`, `currentColor`, `transparent`), never a
colour literal. A band that paints its own background SHALL also name the token
for the text on it.

#### Scenario: One token repaints every surface

- **GIVEN** a rendered portal
- **WHEN** only `--utrecht-document-background-color` is changed on `:root`
- **THEN** the page, its container and the category cards all compute the new
  colour, and no colour literal stands behind the token on any of them
- **AND** the header bars and the primary navigation follow the header tokens
  a theme set may name (`--tilburg-header-background-color`,
  `--conduction-primary-top-nav-background-color`), so a set chooses its own
  header ground

#### Scenario: A colour literal in a portaliq stylesheet is refused

- **GIVEN** a stylesheet under `css/` that is not vendored design system CSS
- **WHEN** it declares `#fff`, `rgb(…)` or a named colour outside a token chain
- **THEN** the style check fails and names the file and line

#### Scenario: A band names its own foreground

- **GIVEN** a theme whose hero band paints itself dark
- **WHEN** the hero renders
- **THEN** its title and lead take `--nldesign-hero-title-color` and
  `--nldesign-hero-body-color`, and neither inherits the browser's black

### Requirement: A portal MUST be able to override its theme's tokens safely (REQ-PTB-002)

A portal SHALL carry optional `tokens`, a map of token name to value, rendered
as a `:root` block after its theme. A name SHALL belong to a themed family
(`nldesign`, `utrecht`, `tilburg`, `conduction`, `ams`, `c`). A value SHALL
contain only the characters a token value needs and SHALL NOT contain `url(`,
`expression`, `javascript:`, `data:`, `@import` or a backslash. A declaration
that fails either rule SHALL be dropped, not escaped.

#### Scenario: A valid override paints

- **GIVEN** a portal on the `conduction-new` set with
  `tokens: {"--nldesign-website-nav-text-color": "#f36c21"}`
- **WHEN** the site renders
- **THEN** the header's menu items compute that colour (the item of the page
  on screen keeps its own current colour) and every other token keeps the
  set's value

#### Scenario: A value that closes the rule is dropped

- **GIVEN** a portal token whose value is `#111; } body { display:none } .x {`
- **WHEN** the site renders
- **THEN** the served CSS contains no `display:none` and the body renders
- @e2e exclude covered by PortalTokenCssTest::testAValueThatClosesTheRuleIsDropped (phpunit)

#### Scenario: An unknown token family is dropped

- **GIVEN** a portal token named `--evil-background`
- **WHEN** the site renders
- **THEN** no declaration for it is served
- @e2e exclude covered by PortalTokenCssTest::testAnUnknownFamilyIsDropped (phpunit)

### Requirement: A theme that extends another MUST load its parent first (REQ-PTB-003)

When a token set declares `extends` in thematiq's catalogue, the site SHALL link
the parent before the child, so the child's declarations win on order. It SHALL
follow at most four `extends` hops and SHALL stop at a set already in the chain.

#### Scenario: The child wins a shared token

- **GIVEN** `frankendesk` extends `lasuite` and both declare
  `--nldesign-color-primary`
- **WHEN** a portal on `frankendesk` renders
- **THEN** the computed primary colour is `frankendesk`'s

#### Scenario: A cycle does not hang the page

- **GIVEN** two sets that extend each other
- **WHEN** a portal on either renders
- **THEN** each set is linked once and the page renders
- @e2e exclude covered by PortalThemeResolverTest::testACycleLinksEachSetOnceAndAChainStopsAtFourHops (phpunit)

### Requirement: The header MUST be a block whose shape the portal chooses (REQ-PTB-004)

The header SHALL render through a `brandHeader` block in the `header` region.
A portal SHALL choose `headerVariant` `double` (title bar above a navigation
bar) or `single` (logo, navigation and sign-in on one bar). An unknown or
missing value SHALL render `double`. The navigation SHALL render in one place
per variant. The site name SHALL NOT be a heading. A register control SHALL
render only when the portal declares a register destination.

#### Scenario: An existing portal keeps its header

- **GIVEN** a portal with no `headerVariant` and no `regions`
- **WHEN** it renders
- **THEN** its header markup matches the hard-coded header on `development`
  before this change, apart from Vue's scoped-style attributes
- @e2e exclude covered by tests/site-shell-blocks.spec.mjs 'an existing portal keeps its header: same markup as the hard-coded header, except the site name is not a heading' (node)

#### Scenario: A single-bar header lists each link once

- **GIVEN** a portal with `headerVariant: "single"`
- **WHEN** it renders
- **THEN** the accessibility tree holds exactly one "Home" link
- @e2e exclude covered by tests/site-shell-blocks.spec.mjs 'a single-bar header lists each link once, and an unknown variant renders double' (node)

#### Scenario: No register destination, no register control

- **GIVEN** a portal whose auth settings name no register destination
- **WHEN** it renders
- **THEN** only the sign-in control appears
- @e2e exclude covered by tests/site-shell-blocks.spec.mjs 'no register destination, no register control; a declared one renders beside sign-in' (node)

### Requirement: The footer MUST be a block whose bands are styled by role (REQ-PTB-005)

The footer SHALL render through a `footerColumns` block in the `footer` region:
a brand column, link columns, and a legal bar with colophon, legal links and
badges. Each band SHALL carry a role class, and no portaliq rule SHALL select a
band by its position. The content contract SHALL project `portal.footer` onto
named keys only, and SHALL drop a social link, legal link or badge that lacks a
label or a destination. An empty colophon SHALL fall back to the portal title.

#### Scenario: A third band changes nothing about the first two

- **GIVEN** a footer with a content band and a legal band
- **WHEN** a third band is appended
- **THEN** the first two compute the same background, padding, font and colour
  as before
- @e2e exclude covered by tests/site-shell-blocks.spec.mjs 'a third band changes nothing about the first two: every positional footer rule is restated by role' (node)

#### Scenario: A link without a destination is dropped

- **GIVEN** `portal.footer.socials` holds an entry with a label and no href
- **WHEN** the content API serves the site
- **THEN** that entry is absent from the response
- @e2e exclude covered by PortalShellTest::testAFooterLinkWithoutADestinationOrLabelIsDropped (phpunit)

#### Scenario: The legal bar always names someone

- **GIVEN** a portal with no `footer.colophon`
- **WHEN** it renders
- **THEN** the legal bar shows the portal title
- @e2e exclude covered by tests/site-shell-blocks.spec.mjs 'the legal bar always names someone: the colophon, else the portal title' (node)

### Requirement: The hero MUST cap its calls to action and keep one outline entry (REQ-PTB-006)

The `hero` block SHALL render an optional eyebrow as a paragraph, a heading, a
lead, and at most two actions. Actions SHALL be links, and an action without a
label or a destination SHALL be dropped. A heading icon and an illustration
SHALL be `aria-hidden`. A full-bleed band that splits the grid SHALL NOT leave
empty grid rows above or below it.

#### Scenario: A third action is not rendered

- **GIVEN** a hero with four actions
- **WHEN** it renders
- **THEN** exactly the first two appear, as links
- @e2e exclude covered by tests/site-grid.spec.mjs 'a third action is not rendered, and an action without a destination is dropped' (node)

#### Scenario: The eyebrow is not a heading

- **GIVEN** a hero with an eyebrow "Diensten" and a title
- **WHEN** a screen reader lists the headings
- **THEN** only the title is listed for the hero
- @e2e exclude covered by tests/site-grid.spec.mjs 'the eyebrow is not a heading: one heading for the hero, and the icon is hidden' (node)

#### Scenario: A band leaves no hole in the grid

- **GIVEN** a page with a hero band at `gridY` 0 and markdown at `gridY` 4
- **WHEN** it renders
- **THEN** the markdown starts directly below the band, with no empty row between
- @e2e exclude covered by tests/site-grid.spec.mjs 'a band leaves no hole in the grid: the run below starts at its own first row' (node)

### Requirement: Blocks MUST take their data as props and nothing else (REQ-PTB-007)

A shell block SHALL receive every visible string as a prop, SHALL emit
navigation and sign-out as events, and SHALL NOT call a translation function or
a router. Before any block mounts, the renderer SHALL remove `style` and `class`
from authored props.

#### Scenario: Authored style never reaches the page

- **GIVEN** a widget whose stored props include
  `style: "position:absolute;top:0"` and `class: "evil"`
- **WHEN** the page renders
- **THEN** no element carries that style or that class

#### Scenario: A block mounts without Nextcloud

- **GIVEN** the header block
- **WHEN** it is mounted at a public origin with no Nextcloud globals
- **THEN** it renders its default strings and emits `navigate` on a link click
- @e2e exclude covered by tests/site-shell-blocks.spec.mjs 'a block mounts without Nextcloud and renders its default strings' (node)

### Requirement: A widget's slot MUST select one of five regions (REQ-PTB-008)

A page SHALL have exactly five regions: `header`, `hero`, `main`, `aside` and
`footer`. A widget's `slot` SHALL name its region, and `body` or an empty slot
SHALL mean `main`. The content contract SHALL serve `body.regions` beside the
existing `body.widgets`, and SHALL list a slot that names no region in
`body.unknownRegions` instead of dropping the widget silently.

#### Scenario: Existing pages need no migration

- **GIVEN** a stored page whose widgets all carry `slot: "body"`
- **WHEN** the content API serves it
- **THEN** every widget is in `body.regions.main` and `body.widgets` is unchanged
- @e2e exclude covered by PortalRegionResolverTest::testExistingPagesNeedNoMigration (phpunit)

#### Scenario: A misspelt region is reported

- **GIVEN** a widget with `slot: "heder"`
- **WHEN** the content API serves the page
- **THEN** `body.unknownRegions` contains `heder`
- @e2e exclude covered by PortalRegionResolverTest::testAMisspeltRegionIsReported (phpunit)

### Requirement: Regions MUST resolve page first, then portal, then default (REQ-PTB-009)

For each region the renderer SHALL use the page's widgets when the page fills
it, the portal's `regions` entry when the page does not, and the built-in
default otherwise. A page SHALL be able to clear a region by naming it in
`body.clearedRegions`, and a cleared region SHALL render nothing. Resolution
SHALL test for a key's presence, never for an empty value.

#### Scenario: A page inherits the portal header

- **GIVEN** a portal whose `regions.header` holds a brand header
- **WHEN** a page with no header widgets renders
- **THEN** it shows the portal's header
- @e2e exclude covered by tests/site-regions.spec.mjs 'a page inherits the portal header, and with no portal regions the default shell renders' (node)

#### Scenario: A page replaces one region

- **GIVEN** a portal hero and a landing page with its own hero widget
- **WHEN** the landing page renders
- **THEN** exactly one hero and one `h1` appear, and they are the page's
- @e2e exclude covered by tests/site-regions.spec.mjs 'a page replaces one region: exactly one hero, and it is the page's' (node)

#### Scenario: A page clears a region

- **GIVEN** a portal with a hero and a page with
  `clearedRegions: ["hero"]`
- **WHEN** that page renders
- **THEN** no hero renders on it and every other page still shows the portal's
- @e2e exclude covered by tests/site-regions.spec.mjs 'a page clears a region, and every other page still shows the portal's' (node)

### Requirement: The page designer MUST preserve regions it does not edit (REQ-PTB-010)

The designer SHALL show and edit only the widgets of the `main` region. Saving
a draft, publishing and discarding SHALL write every widget outside `main`, and
`clearedRegions`, back unchanged.

#### Scenario: Publishing a layout keeps the page's hero

- **GIVEN** a page with a hero widget and three `main` widgets
- **WHEN** an editor moves a `main` widget and publishes
- **THEN** the served page still has the hero widget with its props and
  geometry, and the moved widget has its new position

### Requirement: A contributed page MUST be reachable at its own route (REQ-PTB-011)

The site SHALL route `/diensten/{app}/{page}` to the page that contribution
declares, resolved from the contributions already loaded for the portal. It
SHALL render `richText` blocks through the site's markdown block and `action`
blocks as forms. An index entry SHALL be a link only when its page exists. An
unknown app or page SHALL show the site's not-found state.

#### Scenario: An index entry opens its page

- **GIVEN** a contribution that declares a page with a `richText` and an
  `action` block
- **WHEN** a visitor follows its entry in the contributions block
- **THEN** the URL is `/diensten/{app}/{page}` and both blocks render

#### Scenario: An entry without a page stays text

- **GIVEN** a contribution entry with no declared page
- **WHEN** the contributions block renders
- **THEN** the entry is not a link
- @e2e exclude covered by tests/site-contribution.spec.mjs 'an entry without a page stays text' (node)

#### Scenario: An unknown page is not found

- **GIVEN** no contribution declares page `onbekend`
- **WHEN** a visitor opens `/diensten/{app}/onbekend`
- **THEN** the not-found state renders with `data-portaliq-status="404"`

### Requirement: A contributed action MUST post where its type is honoured (REQ-PTB-012)

An action form SHALL send only the fields its manifest declares. A `create`
action SHALL post to `POST /portal/api/collections/{register}/{schema}`, and
every other type SHALL post to the endpoint-forward route. A form SHALL render
for a signed-out visitor only when the action is `type: create` and
`anonymous: true`; otherwise it SHALL show that sign-in is needed. An anonymous
create SHALL be stored with the system identity as owner, even when the browser
holds a Nextcloud session.

#### Scenario: An anonymous report is sent without a session

- **GIVEN** a signed-out visitor on a page with a `create` action marked
  `anonymous: true`
- **WHEN** they submit the form
- **THEN** one request goes to the collection route with no `Authorization`
  header, and the object is created

#### Scenario: The flag on another type raises no form

- **GIVEN** an action of another type marked `anonymous: true`
- **WHEN** a signed-out visitor opens the page
- **THEN** the page shows that sign-in is needed and no form
- @e2e exclude covered by tests/site-contribution.spec.mjs 'the flag on another type raises no form' (node)

#### Scenario: A Nextcloud session does not claim an anonymous report

- **GIVEN** a browser signed in to Nextcloud as `admin`
- **WHEN** it submits the anonymous create
- **THEN** the stored object's `_owner` is not `admin`

### Requirement: The chrome MUST meet WCAG 2.1 AA on what is actually painted (REQ-PTB-013)

Every text node in the header, hero, cards, footer and contributed pages SHALL
reach 4.5:1, or 3:1 for large text, against the first ancestor that paints a
background, with translucent colours composited first. Each page SHALL have
exactly one `h1`, SHALL NOT skip a heading level downwards, and SHALL NOT
scroll horizontally at 390px. The check SHALL prove it can fail before it
reports a pass.

#### Scenario: The check refuses to pass blind

- **GIVEN** the surface check starting a run
- **WHEN** its injected low-contrast text, second `h1` and 3000px element are
  not all detected
- **THEN** the run exits non-zero without judging any page

#### Scenario: A skipped heading level is named

- **GIVEN** a page that renders an `h1` and then card headings at `h3`
- **WHEN** the surface check runs
- **THEN** it fails naming the jump and the heading text

### Requirement: The public content API answers other sites (REQ-RSP-016)

The portal's public content API SHALL answer a request from another site's browser with the cross-origin headers that let that site read the answer. No other route of the app SHALL get those headers.

#### Scenario: A municipal website reads a page
- **WHEN** a script on another site requests a published page from the content API
- **THEN** the answer carries the cross-origin headers and the page
Browser: tests/e2e/site-public-api-cors.spec.ts (a page served at a second origin reads the page); Unit: tests/Unit/Middleware/PublicApiCorsMiddlewareTest.php

#### Scenario: Another route stays closed
- **WHEN** the same script calls a resident's own API route
- **THEN** the answer carries no cross-origin header

### Requirement: A visitor may look up one record by its reference and a postcode

Portaliq MUST offer `GET /api/content/lookup` to a visitor who is not signed in, on a portal
whose content is public. It MUST ask the named app's provider `lookupByReference` only for a
well-formed reference (letters, digits and dashes, 3 to 40 characters) and a Dutch postcode, and
MUST return only the title, facts and sections of the answer. Every miss (bad input, an app
without the method, a failing app, no match) MUST answer the same 404, MUST count toward the
brute-force throttle, and no answer MAY be cached.

#### Scenario: The right number and postcode
- GIVEN planninq answers ZI-2026-0917 at postcode 2999DA
- WHEN a visitor asks for `ZI-2026-0917` and `2999 da`
- THEN the answer holds the project's title, facts and steps, and no documents or actions
- @e2e exclude covered by ReferenceLookupTest::testAMatchAnswersTitleFactsAndSectionsOnly (phpunit)

#### Scenario: The right number with another postcode
- GIVEN the same project
- WHEN a visitor asks for `ZI-2026-0917` and `2999 DB`
- THEN the answer is 404, the same as for a number that does not exist
- @e2e exclude covered by ReferenceLookupTest::testAWrongPostcodeIsNoMatch and ContentLookupControllerTest::testAMissIsAThrottled404 (phpunit)

### Requirement: The page a lookup form opens may show the app's answer

Site widget `nlLookupAnswer` MUST read the reference and the postcode from the page address
(fields `reference` and `postcode`, or the names the author sets), ask the lookup endpoint in the
page language, and show the title, the facts and the sections; with nothing to ask it MUST ask
for both values, and with no match it MUST say nothing was found.

#### Scenario: Mijn Zuidwaard, "Stand bekijken"
- GIVEN the Mijn Zuidwaard start page with the lookup block
- WHEN a visitor enters ZI-2026-0917 and 2999 DA and presses "Stand bekijken"
- THEN `/stand-van-je-klus` shows "Warmtepomp Dijkweg 14", where it stands, the next appointment and the engineer

### Requirement: A link list may draw as a card on the primary colour

`nlLinkList` MUST accept `display: inverse`: a rounded card on the primary colour (the inverse
sign-in card's colours) whose heading, intro, links and link descriptions are in the light text
colour, the links drawn as outlined buttons side by side that wrap on a narrow screen. Every other `display` value MUST render as before, and an unknown value MUST stay `plain`.

#### Scenario: "Storing buiten kantoortijd?"
- GIVEN the Mijn Zuidwaard start page with "Storing buiten kantoortijd?" as `display: inverse`, an intro and two links
- WHEN the page renders
- THEN the heading, the intro and both links read light on the primary colour, the links as outlined buttons on one line as board zuidwaard/PtStart draws "Bel 0800 000 0000" and "Storing melden"

### Requirement: A link list may draw as an index of cards with search and topics

`nlLinkList` MUST accept `display: grid`: its links stand as cards, `columns` (2 to 4, else 3) to a
row and one to a row on a narrow screen; the whole card is the link, with the label as its title,
the description under it and the facts in a muted line. With `groups` (each `{heading, links}`) the
cards stand per group under the group's own heading, in a section that heading names; without
groups the `links` form one group without a heading. With `searchLabel` a search field stands
above the cards, and every word typed MUST occur in a card's label, description or facts, case
and accents ignored, for the card to stay. With `topics` (each `{id, label}`) a row of toggle
buttons stands above the cards, first one for all, and a chosen topic keeps only the links whose
`topics` name it. A group left without cards MUST be left out with its heading; with no card left
the list MUST say that nothing was found, and a status line MUST tell a screen reader how many
cards are in view. The narrowing MUST happen in the browser without a request. Read without
JavaScript, the list MUST still list every link of every group. Every other `display` value MUST
render as before.

#### Scenario: "Alle diensten" on Mijn Lindenmark
- GIVEN the Mijn Lindenmark page /diensten, a `display: grid` link list with three groups of three services, a search field and the topics Wonen en verhuizen, Reisdocumenten, Burgerlijke stand, Bevolkingsregister and Openbaarheid
- WHEN the page renders
- THEN it reads as board frankendesk/PtCatalogue: the search field, the topic buttons with Alles pressed, and three rows of three cards each under their heading, each card ending in what is needed, the cost and the time
- AND choosing Reisdocumenten keeps only Paspoort aanvragen, Identiteitskaart aanvragen and Document kwijt of gestolen under Reisdocumenten
- AND typing "paspoort" keeps the cards that name it, and typing a word no card holds says that nothing was found

### Requirement: A card with one link and no heading is a tile

An `nlLinkList` with `display: card`, no heading and exactly one link MUST draw as a tile: the whole card
is the link, the label is the tile's title in the primary colour with a chevron in the accent colour at
its end, and the link's description stands under it. A card with a heading or with more links MUST
render as before.

#### Scenario: "Storing melden" on the Mijn Zuidwaard start page
@e2e exclude held in tests/site-board-columns.spec.mjs; live beside board zuidwaard/PtStart in tasks.md T03
- GIVEN the Mijn Zuidwaard start page, whose six cards under "Wil je iets regelen zonder in te loggen?" each hold one link with a description
- WHEN the page renders
- THEN each card reads its title with an orange chevron and its description under it, and a click anywhere on the card opens the page

#### Scenario: A card of links keeps its look
@e2e exclude held in tests/site-board-columns.spec.mjs
- GIVEN a card with the heading "Regelen" and one link, or a card with two links
- WHEN it renders
- THEN it is a card of links as before, with no chevron

### Requirement: A news item shows on a portal's public website only when staff put it there

A `newsItem` MUST be served to the public website of a portal only when its status is `published`, its `public` flag is the boolean `true` and its `portal` equals that portal's slug. An item whose target names single children MUST NOT be served publicly, whatever its flag says. A public read MUST return only the id, title, a plain-text intro, the publication moment, the staff-written `audienceLabel` and an image; it MUST NOT return the target, the author, the read receipts or the translations. An image MUST be served only when it is a published item of the same portal's media library. The read MUST apply the portal's declared sign-in modes like every other content read, and MUST be publicly cacheable only for a caller without a bearer. Updating an item without naming `public` MUST leave its website choice unchanged.

#### Scenario: A whole-school item on the website
- GIVEN a published `newsItem` with `public: true`, `portal: "wilgenboom"` and `audienceLabel: "hele school"`
- WHEN a visitor who is not signed in asks `/api/content/news?portal=wilgenboom`
- THEN the item is in the list with its title, intro, date and "hele school"
- AND the response carries no target, author or read receipts
- @e2e exclude covered by PublicNewsReaderTest::testOnlyPublicPublishedItemsOfThisPortalAreListed and PublicNewsReaderTest::testAVisitorGetsNoTargetAuthorOrReceipts (phpunit)

#### Scenario: An item about one child stays off the website
- GIVEN a published, public item for `wilgenboom` whose target names a child
- WHEN the website's news is read
- THEN the item is not in the list and its own address answers 404
- @e2e exclude covered by PublicNewsReaderTest::testAnItemAboutSingleChildrenNeverShowsPublicly and ContentNewsControllerTest::testAnUnknownPortalOrItemIsTheShared404 (phpunit)

#### Scenario: Another portal's item is not this portal's news
- GIVEN a public item for `vaartveld`
- WHEN `wilgenboom`'s news is read
- THEN the item is not in it
- @e2e exclude covered by PublicNewsReaderTest::testOneItemCarriesItsBodyAndAnotherPortalGetsNothing (phpunit)

#### Scenario: A photo from outside the library is not shown
- GIVEN a public item whose only photo is an address on another site
- WHEN it is read publicly
- THEN its image is empty
- @e2e exclude covered by PublicNewsReaderTest::testOnlyAPhotoFromThisPortalsPublishedLibraryIsShown (phpunit)

#### Scenario: Editing the text keeps the item on the website
- GIVEN a public item
- WHEN staff save new text through a screen that does not send `public`
- THEN the item is still public on the same portal
- @e2e exclude covered by NewsControllerTest::testUpdateWithoutTheWebsiteChoiceKeepsIt (phpunit)

### Requirement: A news list shows the news staff put on the website

The `nlNewsList` widget MUST show the newest public items of the serving portal, at most its `limit` (1 to 12). With `featured` on and the `list` display, the newest item MUST lead with its photo, its date and audience, its title as a link and its intro; the others MUST be rows of date (and audience when `showAudience` is on) and title. The `compact` display MUST show rows only. An item MUST link to `<articleRoute>/<id>`. On a page whose route names an item, that item MUST be left out. Which portal is read MUST come from the host, not from the placement.

#### Scenario: The home page's news
- GIVEN three public items for the portal and a news list with `limit: 4`
- WHEN the home page renders
- THEN the newest item leads and the other two are rows
- AND each links to `/nieuws/<id>`

#### Scenario: Related news beside an article
- GIVEN the article page for item `n1` with a compact news list beside it
- WHEN it renders
- THEN `n1` is not in the list

### Requirement: A news article page shows one public item chosen by the route

The `nlNewsArticle` widget MUST show the public item whose id is the trailing route segment handed over by the host, with its date and audience, its title as the page heading, its first paragraph as the lead, its photo and the rest of its body through the site's sanitising markdown renderer. An id that is not a public item of the serving portal MUST read as not found, with a link back, never as an error. A placement MUST NOT be able to pin the widget to one item.

#### Scenario: An item that is not public
- GIVEN an id of a draft item
- WHEN `/nieuws/<id>` is opened
- THEN the page says the item does not exist or is no longer on the website, and links back to the news

### Requirement: A task list shows a portal's most asked tasks as tiles

The `nlQuickTasks` widget MUST render its authored items as at most twelve tiles in one card, each tile ONE link holding a decorative icon, the label and an arrow. A tile without a label, or whose address is not a path inside the site or an `http(s)`, `mailto` or `tel` address, MUST be left out. A path inside the site MUST become the site's own address for that route, and a plain click on it MUST stay in the site. `columns` MUST be 2, 3 or 4 on a wide screen; a phone MUST show one column. With `overlap` the card MUST be pulled up over the band above it.

#### Scenario: Eight tasks in three columns
- GIVEN eight items and `columns: 3`
- WHEN the home page renders at 1440px
- THEN the card shows the eight tiles in three columns, each one link

#### Scenario: A script address is refused
- GIVEN an item whose address is `javascript:alert(1)`
- WHEN the card renders
- THEN that item is not a tile

### Requirement: A dated list shows each date as a tile or a label

The `nlEventList` widget MUST render its items sorted by date, each with a date tile (`display: tiles`, the day and the short month in the page language, the full date for assistive technology) or a date label (`display: labels`, the authored `dateLabel` or the day or run of days), the title (a link when the item has a usable address), a meta line and a note whose tone (`neutral`, `positive`, `warning`) only adds weight to words. With `upcomingOnly` on, an item whose last day is before today MUST be left out. An item without a title or a readable date MUST be left out.

#### Scenario: This month at school
- GIVEN items on 1, 7, 9 and 29 October and today is 5 October
- WHEN the list renders with tiles
- THEN it shows 7, 9 and 29 October in that order, each as a tile

#### Scenario: A run of days as a label
- GIVEN an item from 17 to 25 October without a `dateLabel`
- WHEN the list renders with labels
- THEN its label reads "17 - 25 okt"
- @e2e exclude covered by tests/site-school-blocks.spec.mjs 'a run of days reads as one label' (node)

### Requirement: The sign-in card offers the portal's own ways in

The host MUST hand `nlSignIn` the portal's own sign-in routes and whether a session is held, after the authored props, so a placement cannot add or change a way in. A way whose address is not a path inside the site MUST be refused. With `display: card` the widget MUST show the heading, intro, the authored points as a check list, one button and a note. Signed out with one way in, the button MUST go straight to it; with several or none known, it MUST go to the sign-in page. Signed in, it MUST lead to the visitor's own area.

#### Scenario: One way in
- GIVEN a portal whose only mode is DigiD and a sign-in card
- WHEN a visitor who is not signed in sees the card
- THEN its button starts the DigiD sign-in

#### Scenario: A placement cannot add a way in
- GIVEN a placement that declares its own `ways` with an address on another site
- WHEN the card renders
- THEN only the portal's own ways are offered

### Requirement: A list may show numbered steps with a title and a line

The `nlList` widget MUST accept lines as text or as `{title, text}`. With `display: steps` it MUST render an ordered list whose numbers are drawn large and whose items show the title and the line.

#### Scenario: Three steps
- GIVEN three lines with a title and a text and `display: steps`
- WHEN the list renders
- THEN it is an ordered list of three, each with its number, title and line

### Requirement: A banner may carry a lead and a link

`nlBanner` MUST render an authored `lead` in bold before the text and, when `linkLabel` has words
and `linkHref` is a path inside the site or a web, mail or phone address, a link after the text; a
plain click on a path inside the site MUST stay in the site. The kind `notice` MUST colour the
strip from `--nldesign-website-notice-*` tokens, falling back to the warning alert's. With `band`
the strip MUST paint edge to edge with its text in the page's container, and the widget grid MUST
emit such a banner as a band. A banner that names none of this MUST render as before.

#### Scenario: The Zuiddrecht "Let op" strip
- GIVEN a banner with lead "Let op", a text, link "Bekijk de openingstijden" to `/contact`, kind `notice` and `band`
- WHEN the home page renders
- THEN the strip runs edge to edge in the notice colours with "Let op" bold, the text and the link, and no close button

#### Scenario: A school's banner
- GIVEN a banner placed with only `kind`, `text` and `closable`
- WHEN the page renders
- THEN it renders inside its grid cell, as it did before

### Requirement: The hero may draw its search plain with popular links

The hero MUST accept `variant: plain`, drawing the heading large and the search form on the band
itself with input and button joined and no card, and `popularLabel` with `popularLinks`: the links
with a label and a followable address, six at most, under the form; a plain click on a path inside
the site MUST stay in the site. The default variant MUST keep the card.

#### Scenario: Zuiddrecht home
- GIVEN the hero with `variant: plain` and four popular links
- WHEN the home page renders
- THEN "Wat wilt u regelen?" is followed by the form and "Veel gezocht:" with four links

#### Scenario: A school's hero
- GIVEN a hero without `variant`
- WHEN the page renders
- THEN the search sits in its card, as before

### Requirement: The task list may draw bare icons and a phone list

`nlQuickTasks` MUST accept `iconStyle: plain` (the icon as a bare stroke in the accent, no round
ground) and, per item, `iconPath`: a path on the 24 grid held to path data (commands, numbers,
spaces, commas, dots and minus signs, at most 400 characters), which MUST win over a named icon and
MUST be dropped otherwise. With `narrow: list` a phone MUST draw the tiles as bare rows without
icons or card under `narrowHeading`, the first `narrowLimit` rows only; a wide screen MUST keep the
card. Without these props nothing changes.

#### Scenario: Zuiddrecht "Direct regelen"
- GIVEN eight tasks with their own `iconPath`, `iconStyle: plain`, three columns, `narrow: list`, `narrowHeading` "Veel gezocht" and `narrowLimit` 6
- WHEN the home page renders at 1440 and at 390 pixels
- THEN the wide page shows the card with red strokes in three columns, and the phone shows "Veel gezocht" over six bare rows

#### Scenario: A path that is not path data
- GIVEN an item whose `iconPath` holds a `<` or a letter outside the path commands
- WHEN the tiles are computed
- THEN that item draws its named icon, or none

### Requirement: A link list may draw as a card or under an accent line

`nlLinkList` MUST accept `display: card` (a bordered, rounded card with bold links) and
`display: accent` (a thick line in the accent above, room under it), and an `intro` line between
the heading and the links. `plain`, the default, MUST render as before.

#### Scenario: "Openbare informatie" and "Meer over afval"
- GIVEN the home's "Openbare informatie" with `display: card` and an intro, and the content page's "Meer over afval" with `display: accent`
- WHEN the pages render
- THEN the first is a bordered card reading heading, intro, link; the second has a red line above its heading

### Requirement: Link columns draw a heading over columns of links on a band

`nlLinkColumns` MUST render a heading over at most four columns, each a `nav` with its own heading
and a list of links with a label and a followable address, on a band that paints edge to edge
(`tone: surface` on the set's surface colour, `tone: plain` on the page's own) with the content in
the page's container. The widget grid MUST emit it as a band. A column without a usable link MUST
be left out.

#### Scenario: "Bestuur en organisatie"
- GIVEN three columns of three links on `tone: surface`
- WHEN the home page renders
- THEN a grey band runs edge to edge with the heading and three columns inside the container

### Requirement: A lookup form opens a page with its answers in the address

`nlLookupForm` MUST render at most four text fields in one row, each with a visible label, and a
button, as a GET form whose action is the authored page when that is a path inside the site or a
web address; a submit on a path inside the site MUST stay in the site and carry the fields as query
parameters. A field without a name or a label MUST be left out; a width MUST be in rem or ch.
With an address the site cannot follow, no form MUST render.

#### Scenario: The postcode form
- GIVEN fields `postcode` and `huisnummer` and the button "Toon mijn afvalkalender" to `/afval`
- WHEN a visitor submits
- THEN the site opens `/afval?postcode=…&huisnummer=…` without leaving the document

### Requirement: Other blocks gain one drawn option each

`nlParagraph` MUST accept `lead` (Utrecht's lead paragraph); `nlTable` MUST accept
`display: boxed` (a bordered, rounded box with a tinted header row) and `captionVisible` (off keeps
the caption for screen readers only); `nlButtonLink` MUST accept `icon: chevron` (an arrow after
the words); `nlNewsList` MUST accept `leadPlaceholder` (words in the photo's place while the lead
has no photo). Each default MUST render as before.

#### Scenario: The content page draws its options
- GIVEN the content page with a lead paragraph, a boxed table without visible caption and a chevron button
- WHEN it renders
- THEN the intro is larger, the table is a bordered box with a grey header row and the button carries an arrow

### Requirement: A breadcrumb reads like the menu

For a crumb whose route the header menu names, the breadcrumb MUST print that menu item's name
instead of the page's title or the humanised path segment.

#### Scenario: The content page breadcrumb reads like the menu
- GIVEN the header menu names `/afval` "Afval" and the page there is titled "Afval scheiden en ophalen"
- WHEN the breadcrumb is computed
- THEN it reads "Home › Afval"
- @e2e exclude covered by tests/site-pixel-match.spec.mjs 'a breadcrumb reads like the menu' (node)

### Requirement: The document language follows the portal

The site's document language MUST be the visitor's `Accept-Language` only when the serving portal
declares no `locales` or declares a locale with the same language; otherwise it MUST be the
portal's first declared locale. With no header the language MUST stay `nl`. A portal with
`defaultLocaleWins: true` MUST serve its first declared locale whatever the browser asks for. A
language the visitor chose with the site's switch (`?lang=`) MUST win over the browser's, and over
`defaultLocaleWins`, when the portal declares it.

#### Scenario: A browser asking for English on a Dutch portal
- GIVEN a portal with `locales: ["nl"]` and a request with `Accept-Language: en-US`
- WHEN the site renders
- THEN `<html lang="nl">`, and the news dates print in Dutch

#### Scenario: A Dutch demo with an English switch opens in Dutch
- GIVEN Zuiddrecht with `locales: ["nl", "en"]` and `defaultLocaleWins: true`
- WHEN a browser asking for `en-US` opens the site
- THEN `<html lang="nl">` and the header shows the switch "Nederlands English"
- AND after the visitor picks English (`?lang=en`) the page is `<html lang="en">`

### Requirement: The Zuiddrecht declaration follows the boards

The Zuiddrecht home and content page MUST be declared with the blocks and options above so that
they render as the boards Home, Contentpagina and MobileHome draw them, and every page reachable
before this change MUST stay reachable.

#### Scenario: The declaration
- GIVEN `lib/Settings/sites/zuiddrecht.json`
- WHEN it is held against the schemas and the blocks
- THEN every option it names exists on the block it names, every link points at a page of the site, and the set of routes is unchanged

### Requirement: The install offer is a dialog over the page that remembers "Not now"

The site's install offer MUST render as a modal dialog over the page (`role="dialog"`,
`aria-modal="true"`, a scrim, fixed position, never in the document flow), with the focus moved
into it on open and held inside it, Escape and the scrim answering "Not now". "Not now" MUST be
remembered in the browser for thirty days, so the offer does not return on every page; without
storage it MUST behave as before. A browser that makes no offer MUST still see nothing.

#### Scenario: The Zuiddrecht demo
@e2e exclude held in tests/install-banner.spec.mjs; seen live by the coordinator
- GIVEN Chrome offers to install the site
- WHEN the home page opens
- THEN the page does not move and a centred dialog asks; "Niet nu" closes it and it stays away on the next page

### Requirement: The search page may draw the boards plain look

`federatedSearch` MUST accept `variant: plain`: the form on the page with input and button joined and
its label for screen readers only, the filter column on the left, the results as bordered cards with
the title in the link colour, and 44px pagination, through rules in `css/site-theme.css`. The labels
of the period filter MUST stay authorable (`periodFromLabel`, `periodToLabel`). The default variant
MUST render as before.

#### Scenario: Zoeken
@e2e exclude held in tests/site-woo-pages.spec.mjs with fixture results; OpenCatalogi is not on the instance
- GIVEN the search block with `variant: plain` and twelve fixture results
- WHEN the page renders
- THEN the form is joined, "12 resultaten" heads the cards and "Vanaf" / "Tot en met" name the period

### Requirement: The publication page may draw the boards cards

`publicationDetail` MUST accept `variant: cards`: the information category as a pill above the title,
the visitor rows in a tinted box, and each document as a card with a file mark, its name, type and
size, and a "Download" button that names the file for assistive tech. The default variant MUST
render as before.

#### Scenario: Publicatie
@e2e exclude held in tests/site-woo-pages.spec.mjs with a fixture publication; OpenCatalogi is not on the instance
- GIVEN a publication in category Woo-verzoeken en -besluiten with two PDF documents
- WHEN the page renders with `variant: cards`
- THEN the pill reads the category, the rows sit in a box and two document cards carry "Downloaden"

### Requirement: A melding may be an amber notice, and two meldingen may stand as halves

An `nlAlert` with `kind: "notice"` MUST draw the set's warning tint with a line in the set's warning
colour along its start, MUST NOT show the warning mark, and MUST be announced politely, as an info
melding is. An action with `look: "link"` MUST render as a text link under the words instead of a
button. On a page with an aside, a row of two placements that are each six columns wide at column 0
and column 6, which no other placement of the run crosses, MUST render as two equal halves across the
page, not as a main column and the aside.

#### Scenario: "Liever bellen?" beside "Online melden" on the Zuiddrecht Home
- GIVEN the Home declaration with "Online melden" (`kind: info`, gridX 0, width 6) and "Liever bellen?" (`kind: notice`, gridX 6, width 6, action `look: link`) in one row, and the page's 340px aside
- WHEN the page renders
- THEN the two stand as equal halves across the page, "Liever bellen?" is an amber card with an amber line and no mark, and "Alle manieren om contact op te nemen" is a text link
- @e2e exclude covered by tests/site-look/notice-and-halves.spec.mjs 'the Zuiddrecht Home draws "Online melden" and "Liever bellen?" as the board does' (node)

### Requirement: The live counts may draw as one card with an intro, a note and a link

An `nlPortalCounts` with `display: "card"` MUST draw its heading, an optional `intro`, the counts as
bordered tiles two to a row, an optional muted `note` and an optional link (`linkLabel`, `linkHref`)
inside one bordered card, in that order. `limit` MUST cap the number of counts shown (0 shows all). A
count the endpoint did not answer stays left out. A placement that names none of these props MUST
render as before. In the card the heading MUST be drawn at the size of a card title, as the cards beside
it, and a long word in a count label MUST break at a syllable, not at any letter.

#### Scenario: "Openbare informatie" on the Zuiddrecht Home
- GIVEN the Home declaration's counts with heading "Openbare informatie", the intro, `display: card`, `limit: 4`, the note and "Zoeken in Woo-publicaties"
- WHEN the page renders with OpenCatalogi answering the counts
- THEN one card in the aside holds the heading, the intro, four count tiles two to a row, the note and the link
- @e2e exclude covered by tests/portal-counts.spec.mjs 'the Zuiddrecht Home holds the counts inside "Openbare informatie"' (node)

### Requirement: An example site may ship a shared block and place it by its title

An example site declaration MAY hold `sharedBlocks`, each a shared block by its title with its widgets.
The installer MUST write a missing block before the pages, owned by the portal's organisation and
published, and MUST write a page's `sharedBlock` placement that names `blockKey` (the block's title) as
the installed block's id, because the content API expands a placement by id. A second install MUST
keep the block, and removing the site MUST delete the block it created.

#### Scenario: "Contact en openingstijden" on the Zuiddrecht Home
- GIVEN the Zuiddrecht declaration with the shared block "Contact en openingstijden" and a Home placement with `blockKey: "Contact en openingstijden"`
- WHEN an administrator installs the example site
- THEN the block exists for organisation zuiddrecht, published, the Home placement names its id, and the Home aside shows the block under "Openbare informatie"

### Requirement: Featured subjects may draw as a list

An `nlFeaturedSubjects` with `display: "list"` MUST draw its heading at the size of a card title and
each subject as one row under a rule: a small square image (an empty muted square when the subject
has none), the title as the link, the summary and the number of publications in muted text. Without
`display`, or with `cards`, it MUST render as before.

#### Scenario: "Uitgelichte onderwerpen" on the Zuiddrecht Home
- GIVEN the Home declaration's featured subjects with `display: list` and opencatalogi featuring Parkeren, Afval and Wonen en leven
- WHEN the page renders
- THEN three rows stand under the heading, each with its image square, linked title, summary and publication count

### Requirement: Beside an aside each column stacks on its own

In a run that draws as a main column beside a fixed aside, the widgets of each column between two
full-width rows MUST stand as one stack, in their authored order, so a tall widget in one column opens
no gap in the other. A full-width widget keeps its own row. Below the narrow breakpoint the stacks
stand one after the other, the main column first.

#### Scenario: "Uitgelichte onderwerpen" under "Nieuws" on the Zuiddrecht Home
- GIVEN the Home's news in the main column and "Mijn Zuiddrecht", "Openbare informatie" and "Contact en openingstijden" in the aside
- WHEN the page renders at 1440
- THEN "Uitgelichte onderwerpen" starts right under the news list, while the aside's three cards stand under each other beside it

### Requirement: A sign-in card may list the portal's own ways in

The `nlSignIn` block in `card` display SHALL accept `listWays`, an ordered list of kinds of way
in. When it names at least one kind the portal offers and the visitor holds no session, the card
SHALL list those ways in that order instead of its one button: the `email-link` way as its form,
every other way as a link with its label, its hint and a DEMO mark on a demo way, with an "of"
line between two ways. It SHALL list only ways the host hands down, and only those whose address
(for the e-mail link: the portal API path) is a path inside the site. With an empty list, or a
session, the card SHALL keep its one button.

The card MAY name `emailLabel`, the label of the e-mail field it lists (board zuidwaard/PtStart "E-mailadres"); without it the field keeps the sign-in page's words.

#### Scenario: The e-mail link and the demo client
- **GIVEN** a portal offering `email-link` and `nextcloud` with one example resident, Wilma Brands
- **AND** a card with `listWays` `["email-link", "example-resident"]`
- **WHEN** a visitor without a session opens the page
- **THEN** the card shows the e-mail form "Stuur mij een inloglink", an "of" line and "Inloggen als Wilma Brands" with a DEMO mark
- **AND** it does not list "Inloggen met je account"

#### Scenario: A kind the portal does not offer
- **GIVEN** a portal offering only `digid`
- **WHEN** a card lists `["email-link"]`
- **THEN** it lists nothing and shows its one button
- @e2e exclude covered by tests/sign-in-card-lists-ways.spec.mjs 'a kind the portal does not offer lists nothing' (node)

#### Scenario: Signed in
- **WHEN** a visitor with a session opens the page
- **THEN** the card shows one button to their own area

### Requirement: A portal follows the instance's house style (REQ-PHS-001)

The site SHALL render a portal with the theme app's active set (its app config `token_set`) when
the portal names no `theme`, or when Portaliq's app config `theme_follows_house_style` is `1`.
Otherwise the portal's own `theme` SHALL win. The stock set `nextcloud`, an empty value and a set
that does not resolve SHALL NOT count as a house style. When the house style replaces a set the
portal named, the portal's own `tokens`, `logo` and `favicon` SHALL NOT be applied. The stored
portal SHALL NOT be changed, and the choice SHALL be read per request.

#### Scenario: The instance asks every portal to follow
- **GIVEN** portal `mijn-kvk` with `theme` `kvk` and its own logo
- **AND** `thematiq token_set` is `rijkshuisstijl` and `portaliq theme_follows_house_style` is `1`
- **WHEN** a visitor opens the portal
- **THEN** the page links `css/tokens/rijkshuisstijl.css` and the rijkshuisstijl logo
- **AND** `/api/content/site` answers `theme` `rijkshuisstijl`

#### Scenario: A portal keeps its own set without the switch
- **GIVEN** the same portal and `theme_follows_house_style` unset
- **THEN** the page links `css/tokens/kvk.css` and the portal's own logo

#### Scenario: A portal without a set
- **GIVEN** a portal without `theme` and `thematiq token_set` `zuiddrecht`
- **THEN** the page links `css/tokens/zuiddrecht.css`

#### Scenario: No house style
- **GIVEN** `thematiq token_set` `nextcloud`
- **THEN** every portal renders as it did
- @e2e exclude covered by PortalHouseStyleTest::testNoHouseStyleLeavesThePortalAsItIs (phpunit)

### Requirement: A portal shows its set's logo or none, never another organisation's (REQ-NFL-001)

With a resolved set, the site SHALL draw the header and navbar logo from the set's logo file and
the footer logo from the set's light logo, else its logo file. When the set ships no logo file,
the site SHALL draw no logo, whatever image the set's token file declares for those roles. The
portal's own token overrides and its own logo SHALL still take precedence.

#### Scenario: A set whose token file carries another organisation's logo
- **GIVEN** a portal wearing `kvk`, which ships no logo file and declares the VNG mark as its header image
- **WHEN** a visitor opens the portal
- **THEN** the header shows no logo and the portal's name stands in its place

#### Scenario: A set with its own logo file
- **GIVEN** a portal wearing `zuiddrecht`
- **THEN** the header shows `zuiddrecht.svg` and the footer `zuiddrecht-dark.svg`

### Requirement: The site header draws the portal's own logo (REQ-PCMS-LOGO-001)

When the serving portal has a `logo` that resolves (a published media item, an http(s) address or a
root-relative path), the site SHALL draw it as the header and navbar logo, over the logo its token set
draws. A portal without a logo SHALL render exactly as before.

#### Scenario: Mijn KVK shows its own logo
- **GIVEN** the portal `mijn-kvk` with theme `kvk` and the KVK logo
- **WHEN** a visitor opens the start page
- **THEN** the header shows the KVK logo, not the logo the token set draws

#### Scenario: A portal without a logo is unchanged
- **GIVEN** the portal `zuiddrecht` without a logo
- **WHEN** a visitor opens a page
- **THEN** the head carries no portal logo style and the header shows the set's logo

### Requirement: The Mijn KVK example site carries the designed footer

The `mijn-kvk` example site SHALL write the footer of board kvk/PtFooter: a brand column with its line
and the button "Contact en openingstijden", the contact column with three lines, the menus "Snel naar" and
"Over deze website", and the demo line in the bottom band.

#### Scenario: A visitor reads the footer
- **WHEN** a visitor opens any page of `mijn-kvk`
- **THEN** the footer shows "Contact", "Snel naar" and "Over deze website" beside the brand column

### Requirement: A portal may name its own light logo for the footer

A portal MAY name `logoInverse` (a media item or an address); the site SHALL draw it as the footer's
logo on the dark band, after the set's light logo. An example site MAY name it as `logoInverseAsset`, a
path under the app's `img/`, which the installer turns into the address. Without it the footer SHALL keep
the set's light logo.

#### Scenario: The white KVK mark on the petrol footer
- **GIVEN** `mijn-kvk` names `logoInverseAsset: example-sites/kvk-logo-light.svg`
- **WHEN** a visitor opens any page
- **THEN** the footer's brand column shows the white KVK mark

#### Scenario: Column titles in the body face
- **GIVEN** a portal with the lockup header on a set naming `--nldesign-website-footer-heading-font-family` and `-font-size`
- **WHEN** a visitor opens any page
- **THEN** the footer's column titles ("Contact", "Snel naar") take that face and size, and the columns start `--nldesign-website-footer-padding-block-start` under the stripe

### Requirement: A list may mark each line with a tick

An `nlList` with `display: checks` SHALL draw each line with a tick in the primary colour before
it and no bullet. Without it the list SHALL render as before.

#### Scenario: A start page lists what waits after signing in
- **GIVEN** a page with an `nlList` of three lines and `display: checks`
- **WHEN** a visitor opens the page
- **THEN** each line shows a tick before its text and no bullet

### Requirement: A task list may draw each task as a tile with a line of text

An `nlQuickTasks` with `look: tiles` SHALL draw each task as a tile of its own: its name and a
chevron on one line and the task's `text`, when given, under it, on the set's card line and corner
tokens. With `look: list` (the default) the list SHALL render as before and ignore `text`.

#### Scenario: Six tasks as tiles
- **GIVEN** a task list with `look: tiles`, three columns and six tasks that each carry a `text`
- **WHEN** a visitor opens the page
- **THEN** six tiles show in two rows of three, each a single link with its name, a chevron and its text

### Requirement: A note may stand on a ground with buttons

An `nlNote` with `tone: subtle` or `tone: inverse` SHALL draw a block on the set's subtle ground or
its primary colour, its heading a level-2 heading, its text under it and up to three `buttons`
(`{label, href}`) under the text: outlined in the action colour on the subtle ground, a ghost button
in the text colour on the primary colour. A button without a label or a usable address SHALL be left
out. Without a `tone` the note SHALL render as the plain note it was.

#### Scenario: A help block on the primary colour
- **GIVEN** a note with `tone: inverse`, the heading "Hulp nodig?" and two buttons
- **WHEN** a visitor opens the page
- **THEN** the block shows on the primary colour with its heading, its text and two ghost buttons

### Requirement: The sign-in card's note may end in a link

An `nlSignIn` card MAY carry `noteLink` (`{label, href}`): a link after the note's text. A set MAY
name the card's padding, the gap between its parts and a rule above the note as tokens; a set that
names none keeps the card as it was.

#### Scenario: The note leads to how an account is made
- **GIVEN** a sign-in card with a note and `noteLink` "Lees hoe dat werkt"
- **WHEN** a visitor opens the page
- **THEN** the note ends in the link "Lees hoe dat werkt"

### Requirement: A set may name the band's room and the grid's gaps

The site SHALL read the room above and under rows on a band, the gap between grid cells and the
gap in a stack of cells from set tokens, with 40px, 8px and 1rem as the defaults.

#### Scenario: A set without the band and grid tokens
- **GIVEN** a portal whose set names none of these tokens
- **WHEN** a visitor opens a page with rows on a band
- **THEN** the band keeps 40px above and under its rows and the cells keep their gaps

### Requirement: A link may carry a chevron before its text

An `nlLink` with `chevron: true` SHALL draw a small chevron in the link's colour before its text.
Without it the link SHALL render as before.

#### Scenario: A start page's "read more" link
- **GIVEN** a page with an `nlLink` "Lees meer over Mijn KVK" and `chevron: true`
- **WHEN** a visitor opens the page
- **THEN** a chevron shows before the link's text, in the link's colour

### Requirement: A page's lead takes the set's website measures

A paragraph block's lead SHALL read the set's website lead tokens (size, weight, line, width)
before its Utrecht lead tokens, so a set that names both shows its website lead on the site. A set
that names no website lead token SHALL keep the Utrecht lead.

#### Scenario: Mijn KVK's start page lead
- **GIVEN** the kvk set, which names an 18px light website lead at most 600px wide and a 20px Utrecht lead
- **WHEN** a visitor opens the Mijn KVK start page
- **THEN** the lead is 18px, light and at most 600px wide

### Requirement: A set may size the start page's headings and colour its sign-in button

The site SHALL draw an `nlHeading` at level 1 at `--nldesign-website-heading-1-font-size`, the tiles
look's heading at `--nldesign-website-heading-2-font-size`, a list of checks in
`--nldesign-website-color-text` and the outline sign-in card's primary button in
`--nldesign-website-signin-button-color`, each only when the set names the token.

#### Scenario: KVK's start page
- **GIVEN** the `mijn-kvk` portal on the kvk set
- **WHEN** a visitor opens the start page
- **THEN** "Inloggen bij Mijn KVK" is 44px, each task name 20px and the "Inloggen" button purple

#### Scenario: A set without the start page tokens
- **GIVEN** a portal on a set that names none of these tokens
- **WHEN** a visitor opens its start page
- **THEN** the headings, the list and the button look as before

### Requirement: The account way in may ask for its fields in the page

When a portal's `modeLabels.nextcloud.form` is `password`, the sign-in page SHALL draw the account
card with a user field, a password field, the card's button and the password reset link, and SHALL
post them to the instance's own sign-in with the instance's request token and the account route as
`redirect_url`. The portal app SHALL NOT receive the password. Without `form` the card SHALL keep its
one button.

The request token MUST be one the platform has stored in the visitor's session, read from the
platform's own sign-in page, with the platform's token route as the fallback. The site page MUST let
the browser name its origin on that post (`<meta name="referrer" content="same-origin">`, as the
platform's own sign-in page does), because the platform refuses a sign-in whose Origin is not one of
its trusted domains.

#### Scenario: Fenna signs in on Mijn KVK
- **GIVEN** Fenna has an account on `mijn-kvk`
- **WHEN** she opens "Inloggen", fills "E-mailadres" and "Wachtwoord" on the card "Met je KVK-account" and presses "Inloggen"
- **THEN** the instance signs her in and she lands on her Mijn KVK overview without seeing the workplace login

#### Scenario: A visitor without a session signs in
- **GIVEN** a visitor who opened the portal and nothing else on the instance
- **WHEN** they fill a working e-mail address and password and press "Inloggen"
- **THEN** the platform signs them in and sends them through the account route back to the portal
- **AND** the post carries the site's own origin, not `null`
- **AND** they do not see the platform's own sign-in page

#### Scenario: A wrong password
- **WHEN** a visitor sends a wrong password
- **THEN** the instance's own sign-in page says so, as it did before

### Requirement: The sign-in page may show ways in this instance does not offer

A portal MAY write `signInPage.unavailable` with a title, a text, a note and up to four buttons
(`{label, icon}`). The page SHALL draw them as a card whose buttons do nothing and are marked
`aria-disabled`. The modes the portal offers SHALL NOT change.

#### Scenario: DigiD on the demo
- **GIVEN** `mijn-kvk` shows "Inloggen met DigiD" and "Inloggen met eHerkenning" as not offered
- **WHEN** a visitor presses "Inloggen met DigiD"
- **THEN** nothing happens and the note under the buttons says the demo uses the KVK account

### Requirement: The sign-in page may carry blocks beside its cards

A portal MAY write `signInPage.blocks`: up to four blocks, each `inverse` or `card`, with a title, a
text, up to three buttons and one link, every address followable. The page SHALL draw them in a
column beside the cards with the staff line under them. With `ground: primary-light` the page SHALL
lie on the set's light primary band.

#### Scenario: Help beside the cards
- **GIVEN** `mijn-kvk` writes the blocks "Hulp bij inloggen" and "Nog geen account?"
- **WHEN** a visitor opens the sign-in page
- **THEN** both blocks stand beside the cards, and "Werk je bij KVK? Ga naar de werkplek" under them

#### Scenario: The page's own parts reach the page
- **GIVEN** a portal whose `signInPage` names `ground`, `unavailable`, `blocks` and `breadcrumb: false`
- **WHEN** a visitor opens its sign-in page
- **THEN** the page lies on the light band without a breadcrumb trail, with the card of ways not offered under the account card and the blocks beside the cards

### Requirement: Block buttons take the set's block button height
The buttons of a toned note and of a sign-in page block SHALL be as high as `--nldesign-website-block-button-height`, edge included, and 44px when the set does not set it.

#### Scenario: Mijn KVK's help block
- GIVEN the kvk set with `--nldesign-website-block-button-height: 48px`
- WHEN a visitor opens Mijn KVK's start page or sign-in page
- THEN "Veelgestelde vragen" and "Bel of chat" in the help block are 48px high

#### Scenario: A set without the block button height
- GIVEN a set that does not set `--nldesign-website-block-button-height`
- WHEN a visitor opens a page with a toned note or sign-in blocks
- THEN their buttons are 44px high, as before

### Requirement: A sign-in card's line is its own row beside blocks
On a sign-in page that carries blocks, a card without a mark SHALL render its line after the card's head, as the card's own row. Elsewhere the line SHALL stay inside the title's block.

#### Scenario: Mijn KVK's account card
- GIVEN mijn-kvk's sign-in page with blocks and the card "Met je KVK-account" without a mark
- WHEN a visitor opens /mijn
- THEN the line "Voor ondernemers die van KVK een account kregen bij hun inschrijving." is a sibling after the card's head
- AND it stands 14px under the title, as before

#### Scenario: A page without blocks
- GIVEN a sign-in page without blocks
- WHEN a visitor opens it
- THEN each card's line stays inside the title's block, as before

### Requirement: The sign-in page may keep its own edge
The site SHALL read the sign-in page's inline room and top room inside the own area from `--nldesign-website-account-signin-inset` and `--nldesign-website-account-signin-padding-block-start`, each falling back to the signed-in content's token.

#### Scenario: Mijn KVK's sign-in page on the header column
- GIVEN the kvk set with the signed-in content inset 24 and the sign-in inset 0 and top room 0
- WHEN a visitor opens /mijn without a session
- THEN the title "Inloggen bij Mijn KVK" starts at x 114 on a 1440px screen
- AND Fenna's overview, once she is signed in, still starts at x 138

#### Scenario: A set without the sign-in room tokens
- GIVEN a set that names neither token
- WHEN a visitor opens the sign-in page
- THEN it keeps the signed-in content's room, as before

### Requirement: A set may draw a band edge to edge
Where a set declares `--nldesign-website-band-full-bleed: on`, rows on a band SHALL draw the band as wide as the page, its rows on the page column. Otherwise the band SHALL keep the page column and paint its ground to the viewport edge as before.

#### Scenario: The Mijn KVK start page
- GIVEN mijn-kvk's start page with its first rows on the primary-light band and the kvk set opting in
- WHEN a visitor opens it on a 1440px screen
- THEN the band is 1440 wide with no shadow and its title starts at x 114

#### Scenario: Another set
- GIVEN a set without the option
- WHEN a visitor opens a page with rows on a band
- THEN the band is the page column wide and its ground reaches the edge by its shadow

### Requirement: Own-area page titles take the set's own-area title line
A resident page's own title SHALL stand on `--nldesign-website-account-title-line-height` when the set sets it, and on the page title's line height otherwise.

#### Scenario: Mijn KVK's Berichten
- GIVEN the kvk set with `--nldesign-website-account-title-line-height: 43.2px`
- WHEN Fenna opens Berichten in Mijn KVK
- THEN the title "Berichten" is 36px on a 43.2px line, 216px from the top of the page

#### Scenario: A set without the own-area title line
- GIVEN a set that does not set `--nldesign-website-account-title-line-height`
- WHEN a resident opens Mijn zaken
- THEN its title stands on the page title's line height, as before

### Requirement: The outline sign-in card's button takes the set's weight
On a site with a designed header, the button of an outline sign-in card SHALL be set in `--nldesign-website-signin-button-font-weight`, and in 600 when the set does not set it.

#### Scenario: Mijn KVK's start page
- GIVEN the kvk set with `--nldesign-website-signin-button-font-weight: 500`
- WHEN a visitor opens Mijn KVK's start page
- THEN "Inloggen" in the "Mijn KVK" card is set in 500

#### Scenario: A set without the sign-in button weight
- GIVEN a set that does not set `--nldesign-website-signin-button-font-weight`
- WHEN a visitor opens a page with an outline sign-in card
- THEN its button is set in 600, as before
- @e2e exclude covered by tests/site-look/signin-button-font-weight.spec.mjs 'the outline sign-in button takes the set weight, 600 by default' (node)

### Requirement: The outlined button of a toned note may have a height of its own
A note on the subtle ground SHALL draw its outlined buttons at
`--nldesign-website-block-button-outlined-height` when the set declares it, else at
`--nldesign-website-block-button-height`, else 44 px. Buttons on the inverse ground SHALL keep
`--nldesign-website-block-button-height`.

#### Scenario: Mijn KVK's "Nog geen account?" button is 44 px high
- GIVEN the kvk set declares the outlined height 44 px and the block button height 48 px
- WHEN a visitor opens the Mijn KVK start page
- THEN "Bedrijf inschrijven" is 44 px high and "Veelgestelde vragen" and "Bel of chat" are 48 px high

#### Scenario: a set without the token is unchanged
- GIVEN a set that declares neither height
- WHEN a page shows a subtle note with a button
- THEN the button is 44 px high, as before

## Notes

- The "A page may carry a hero image reference" and "A public page may embed
  a lead-capture form widget" requirements were added by the
  `contribution-landing-page-action` change (delta:
  `openspec/changes/contribution-landing-page-action/specs/portaliq-cms/spec.md`);
  same sync discipline until that change archives.

### Requirement: The header may carry a utility bar and one action (REQ-HUB-001)

A `brandHeader` block MAY name `utilityLine` (text, or text per language), `action`
(`{label, route}`, the label as text or per language) and `logoOnly`. An `action` MAY instead name
`href`, an https address on another site, which SHALL be opened as an ordinary link; `appearance`
`primary` SHALL draw it filled instead of outlined, and `signedOutOnly` SHALL draw it for visitors
only. A portal's `headerTools.signIn` (text or per language) SHALL replace the signed-out account
button by a plain link with that word. A text per language SHALL
read in the page's language, else in Dutch, else not at all. With a `utilityLine` the header
SHALL draw a bar above the masthead with the line, and a designed header SHALL draw its languages
and its way in there, once. An `action` whose route is an in-site route and whose label is not
empty SHALL be drawn as one outlined button at the end of the masthead, linking to that route on
this host; any other action SHALL draw nothing. With `logoOnly` the portal name SHALL be read by
screen readers only. Without these props the header SHALL be drawn as before. On a phone, a
designed `single` header SHALL fold its menu behind the Menu button.

#### Scenario: The company header in English
- **GIVEN** portal `mijn-zuidwaard` with `headerVariant` `single` and a header block with `utilityLine` `{nl: "Storing? Bel 0800 000 0000, …", en: "A fault? Call 0800 000 0000, …"}`, `action` `{label: {nl: "Offerte aanvragen", en: "Request a quote"}, route: "/offerte-aanvragen"}` and `logoOnly`
- **WHEN** a visitor opens the site in English
- **THEN** the bar above the masthead reads "A fault? Call 0800 000 0000, …" beside the languages and the way in
- **AND** the masthead shows the logo, the menu and an outlined "Request a quote" to /offerte-aanvragen

#### Scenario: An action off the site
- **GIVEN** an `action` with route `https://example.org`
- **THEN** no action is drawn
- @e2e exclude covered by tests/brand-action-link.spec.mjs 'anything else draws nothing' (node)

#### Scenario: An action to another site, filled, for visitors
- **GIVEN** an `action` with no route, `href` `https://commonground.nu/aanvragen`, `appearance` `primary` and `signedOutOnly` `true` (board commonground/PtHeader)
- **WHEN** a visitor opens the site
- **THEN** the masthead shows a filled "Omgeving aanvragen" button that opens that address as an ordinary link
- **AND** once signed in no action is drawn (board commonground/PtStart)
- **AND** an `href` that is not an https address draws nothing
- @e2e exclude covered by tests/brand-action-link.spec.mjs 'an https address on another site is an ordinary link, filled when primary', 'a visitors-only action is gone once signed in' and 'anything else draws nothing', and tests/header-utility-bar.spec.mjs 'an action may lead to another site over https, filled, for visitors only' (node)

#### Scenario: The signed-out way in as a word
- **GIVEN** a portal whose `headerTools.signIn` is `{nl: "Inloggen", en: "Log in"}` and that names an account label
- **WHEN** a visitor opens a designed header
- **THEN** the way in is the plain link "Inloggen" to the own area, without the person icon, in place of the filled account button

### Requirement: The utility bar may carry the tools without a line

A `brandHeader` block with `utilityTools: true` on a designed header SHALL draw the utility bar with
the languages and the way in even when it names no line, and the masthead SHALL then not repeat
them. With `otherLanguagesOnly: true` the bar SHALL name only the languages the page is not in. With
`languageIcon: true` each language SHALL carry a small globe before its name, hidden from screen
readers.
Without these props the bar SHALL show only for a block that names a line, as before.

#### Scenario: The Mijn KVK header for a visitor
- **GIVEN** the `mijn-kvk` portal in Dutch and English with `utilityTools` and `otherLanguagesOnly`
- **WHEN** a visitor opens the start page
- **THEN** the grey bar above the logo shows "English" and "Inloggen", and the logo row shows neither

#### Scenario: The other language with its globe
- **GIVEN** the `mijn-kvk` header block with `languageIcon: true`
- **WHEN** a visitor opens a Dutch page
- **THEN** "English" in the grey bar has a globe before it, and a screen reader reads only "English"
- @e2e exclude covered by tests/language-nav.spec.mjs 'with icon the switch puts a hidden globe before each language, without it none' (node)

### Requirement: The brand stripe may run along the top of the header

A `brandHeader` block with `stripePlacement: top` SHALL draw the set's brand stripe above the whole
header and none under the menu bar, which SHALL close with a hairline in the border colour. Without
it the stripe SHALL hang under the menu bar as before.

#### Scenario: The stripe at the top
- **GIVEN** a portal on a set with a 6px brand stripe and `stripePlacement: top`
- **WHEN** a visitor opens any page
- **THEN** the stripe is the first 6px of the page and the menu bar ends in a 1px line

### Requirement: The header may set the portal's name as a lockup

A `brandHeader` block with `lockup: true` SHALL draw the logo, a thin vertical rule and the portal's
name as a label in the text colour, not in capitals, centred on one line. Without it the name SHALL
render as before.

#### Scenario: Mijn KVK beside the logo
- **GIVEN** the `mijn-kvk` portal with `lockup`
- **WHEN** a visitor opens the start page
- **THEN** "Mijn KVK" stands after a thin rule beside the logo, in sentence case and smaller than the logo

#### Scenario: Only the other language, still shown
- **GIVEN** a portal with the locales `nl` and `en` and `otherLanguagesOnly`
- **WHEN** a visitor opens a Dutch page
- **THEN** the utility bar shows one link, "English", and no "Nederlands"

### Requirement: The hero's popular links read on the band the set draws (REQ-HLR-001)

When the portal's set, and every set it extends, declares no `--nldesign-hero-background-color`,
the hero band is the primary colour, and the plain hero's popular label and links SHALL take
the hero's own type colour (`--nldesign-hero-body-color`). When the set declares a hero ground,
they SHALL keep the set's muted ink and primary link colour.

#### Scenario: A municipal portal restyled to a set with a primary hero
- **GIVEN** portal `zuiddrecht` wearing `rijkshuisstijl`, which declares no hero ground
- **WHEN** a visitor opens the home page
- **THEN** "Veel gezocht:" and its links are drawn in the hero's type colour on the blue band

#### Scenario: A set with a light hero of its own
- **GIVEN** portal `zuiddrecht` on its own set `zuiddrecht`, which declares a light hero ground
- **THEN** the label stays muted ink and the links the primary colour

### Requirement: A page may paint rows on a band of the theme (REQ-ROB-001)

A grid page body MAY name `bands`, a list of `{from, to, tone}`. The site SHALL draw the main
region's widgets whose `gridY` lies from `from` up to (not including) `to` as one run, painted
from the left to the right edge of the window on the tone, with the widgets inside the page's
container. The tone `primary-light` paints the set's `--nldesign-color-primary-light`; the tone
`split` paints the window's left half on `--nldesign-website-band-split-start` and its right half
on `--nldesign-website-band-split-end`, each falling back to `--nldesign-color-primary-light`.
A band whose `from` and `to` are not whole numbers with `0 <= from < to`, or whose tone is
another value, SHALL paint nothing. Other regions SHALL NOT draw a page's bands. Without
`bands`, a page SHALL render as before.

#### Scenario: A start page's welcome on a light band
- **GIVEN** the start page of `mijn-zuidwaard` with `bands: [{from: 0, to: 4, tone: primary-light}]`
- **AND** the welcome on rows 0 to 3 and the sign-in card on rows 0 to 3 beside it
- **WHEN** a visitor opens the start page
- **THEN** the welcome and the card stand on a band of `--nldesign-color-primary-light` that reaches both edges of the window
- **AND** the services below row 4 stand on the page ground

#### Scenario: The sign-in band in two halves
- **GIVEN** the start page of `mijn-commonground` with `bands: [{from: 0, to: 4, tone: split}]` and the portal tokens `--nldesign-website-band-split-start` yellow and `--nldesign-website-band-split-end` blue (board commonground/PtSignIn)
- **WHEN** a visitor opens the start page
- **THEN** the dark card stands on yellow reaching the left edge of the window and the sign-in card on blue reaching the right edge

#### Scenario: A band with a tone the site does not know
- **GIVEN** `bands: [{from: 0, to: 2, tone: red}]`
- **THEN** the page renders as without bands
- @e2e exclude covered by tests/site-grid.spec.mjs 'a page names its row bands; a band without a range or a known tone is left out' (node)

### Requirement: A collection scoped on the row's own id reads that row

A collection a contribution scopes on the row's own `id` (or `uuid`), without a join, MUST read the row whose id is the scope value: the read MUST select it by id, because OpenRegister ignores an `id` filter, and the row MUST still be verified against the scope value.

#### Scenario: Her own profile by its id
- **GIVEN** a collection on `learner-profile` scoped on `id` with the pupil's `learnerRef` claim
- **WHEN** portaliq reads it for her
- **THEN** her own profile is read, and no other profile
- @e2e exclude asserted in PHPUnit (`PortalObjectReaderOwnIdScopeTest`) and live on 29 Nov 2026 (the read returned nothing before)

### Requirement: A portal may give its header another shape while signed in
A portal MAY name a `signedInHeaderVariant` (`double`, `single` or `emblem`). While a client or resident is signed in, the site SHALL render the header in that shape; signed out, and when the field is empty or unknown, it SHALL render `headerVariant`. Board commonground/PtHeader draws the visitor's header on one row; the signed-in boards (commonground/PtTickets, PtStart, PtUsers) put the own-area menu in a bar under the portal name.

#### Scenario: Mijn commonground.nu signed in
- **GIVEN** the portal `mijn-commonground` with `headerVariant` `single` and `signedInHeaderVariant` `double`
- **WHEN** Sanne opens her tickets signed in
- **THEN** the own-area menu stands in its own bar under the masthead, and a visitor still sees the one-row header
- @e2e exclude asserted in `tests/site-shell-blocks.spec.mjs` and `PortalShellTest`; checked in the conduction demo on 20 Dec 2026
