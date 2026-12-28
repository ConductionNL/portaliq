---
example: true
capability: dashboard-page
status: example
built_by: openspec/changes/example-change
---

# Dashboard Page Specification

> ⚠️ **EXAMPLE SPEC** — This spec lives in the `portaliq` repository
> as a demonstration of the OpenSpec format. It describes the behaviour of
> `lib/Controller/DashboardController.php` in the template's own code, but the
> capability name, REQs, and scenarios are reference material — apps built from
> this template should replace this content with their own.

## Purpose

Serves the single-page application (SPA) that is the user-facing front end of
an OpenSpec-based Nextcloud app. The controller is deliberately thin: it
renders a Twig template that boots the Vue bundle, and it provides a
catch-all route so that the Vue router's history mode can resolve deep links
without hash (`#`) fragments.

## Requirements

### Requirement: Render the main dashboard SPA entry point (REQ-DASH-001)

The system MUST expose a public (no-admin-required, no-CSRF-token-required) HTTP endpoint that returns the Twig `index` template for the app. The template is responsible for loading the Vue bundle; the controller MUST NOT perform any business logic beyond template selection.

#### Scenario: Authenticated user opens the dashboard

- GIVEN a signed-in Nextcloud user navigates to `/apps/portaliq/`
- WHEN the request reaches `DashboardController::page()`
- THEN the system MUST return a `TemplateResponse` for template `index` under app id `portaliq`
- AND the response MUST be accessible without an admin role (`#[NoAdminRequired]`)
- AND the request MUST be accepted without a CSRF token (`#[NoCSRFRequired]`) so that first-request GETs work
- @e2e tests/e2e/app-shell-and-admin.spec.ts ('a signed-in user opens the dashboard and the SPA mounts'); also `DashboardControllerTest::testPageRendersThePortaliqIndexTemplate`

### Requirement: Catch-all route for Vue history-mode deep links (REQ-DASH-002)

The system MUST expose a catch-all route that also returns the dashboard SPA so that any path under the app's URL root resolves to the same Vue bundle. This lets the Vue router's history mode (not hash mode — per ADR-004) own in-app routing, while the Nextcloud server still serves the SPA for every sub-path.

#### Scenario: Deep link to an in-app route

- GIVEN a user opens `/apps/portaliq/items/abc-123` directly (e.g. from an external link)
- WHEN the request reaches `DashboardController::catchAll()`
- THEN the system MUST return the same `TemplateResponse` as `page()`
- AND the Vue router MUST resolve the `/items/abc-123` path client-side after hydration
- AND the catch-all MUST be public in the same sense as `page()` (`#[NoAdminRequired]`, `#[NoCSRFRequired]`)
- @e2e tests/e2e/app-shell-and-admin.spec.ts ('a deep link to /features-roadmap renders FeaturesRoadmap and the router keeps the path'); also `DashboardControllerTest::testCatchAllRendersTheSameTemplateAsPage`

### Requirement: The SPA shell mounts `CnAppRoot` from the bundled manifest (REQ-DASH-003)

REQ-DASH-001/002 cover the server half of the SPA entry point. This requirement
covers its client half: `src/App.vue` is the Tier-4 app shell (ADR-024) and MUST
mount a single `<CnAppRoot>`, driven entirely by data rather than by hand-written
page markup.

The shell MUST forward, unchanged, the `manifest` it is given at bootstrap plus
the component registries `CnAppRoot` resolves widgets against — `customComponents`
(v1) and `registry` (the ADR-036 five-kind registry, v2). Both registries MUST be
accepted together, so a manifest may be migrated page by page rather than in one
cut-over.

The shell MUST also host exactly one `CnObjectSidebar` and expose the reactive
`objectSidebarState` channel via `provide()`, so that descendant `CnDetailPage`
instances drive that single sidebar instead of each rendering their own.

@e2e exclude structural shell contract, not a user-visible behaviour — what this
requires (one `<CnAppRoot>`, both registries forwarded, one hosted sidebar) is
asserted by inspecting the component, and any page-level browser test that
rendered at all would already depend on it being true; a dedicated e2e would
restate the precondition of every other e2e in this repo.

#### Scenario: Boot with a v2 manifest

- GIVEN `main.js` mounts `App` with a `manifest` prop and a `registry` prop
- WHEN the shell renders
- THEN it MUST render one `<CnAppRoot>` and pass `manifest`, `customComponents`,
  `pageTypes` and `registry` through unchanged
- AND it MUST NOT render page markup of its own beyond the named slots
- @e2e exclude covered by tests/app-shell.spec.mjs 'the shell renders one CnAppRoot and passes manifest, components, page types and registry through unchanged' (node --test, run by check:specs)

#### Scenario: A detail page opens the object sidebar

- GIVEN a descendant `CnDetailPage` injects `objectSidebarState`
- WHEN it sets `active` to `true` and populates the object identifiers
- THEN the shell's single `<CnObjectSidebar>` MUST render with those values
- AND no second sidebar instance may be created for the same app shell
- @e2e exclude covered by tests/app-shell.spec.mjs 'a detail page that opens the channel gets the one sidebar, with its object' (node --test, run by check:specs)

### Requirement: The dashboard shows traffic and availability of all portals together (REQ-DFP-001)

The dashboard SHALL show the visitors of the last 7 days and last month's availability of all published portals together as KPIs, a card with last month's availability per portal, and a card with page views, sessions, visitors and the share of engaged sessions of the last 7 days with the most viewed pages. The figures SHALL come from admin-only routes whose permission check runs before any record is read. Without traffic the engaged share SHALL be empty, never a division by zero. The existing KPIs SHALL stay.

#### Scenario: Two portals
- **GIVEN** the website had 15 visitors and Mijn Zuiddrecht 9 in the last 7 days
- **THEN** "Bezoekers, laatste 7 dagen" reads 24
- **AND** the most viewed pages of both portals are listed, most viewed first
- @e2e exclude covered by PortalOverviewTest::testTrafficOfAllPortalsAddsUp (phpunit)

#### Scenario: Not an administrator
- **WHEN** a user who is not an administrator asks an overview route
- **THEN** Nextcloud refuses it before any record is read
- @e2e exclude covered by PortalOverviewControllerTest::testOnlyAnAdministratorIsAnswered (phpunit)

#### Scenario: A roll-up portal is not counted twice
- **GIVEN** a published roll-up portal whose traffic is the sum of two member portals
- **THEN** the overview's figures and most viewed pages count the members once and leave the roll-up out
- @e2e exclude covered by PortalOverviewTest::testARollupPortalIsNotCountedAgain (phpunit)

### Requirement: The page carries what the shell reads on every page (REQ-DASH-004)

The app page SHALL carry the signed-in user's stored preferences as `user_preferences` and, for an administrator, the setup status as `setup_status`, so the shell does not ask `GET /api/preferences/{key}` or `GET /api/setup/status` for them.

#### Scenario: an administrator opens the Dashboard
- **WHEN** an administrator opens `/index.php/apps/portaliq/`
- **THEN** the page SHALL carry `user_preferences` and `setup_status`
- **AND** the page SHALL NOT request `/api/preferences/cn_saved_view_menu` or `/api/setup/status`
- @e2e exclude covered by DashboardControllerTest::testAnAdministratorsPageCarriesPreferencesAndSetupStatus (phpunit)

#### Scenario: a staff member who is not an administrator
- **WHEN** a staff member who is not an administrator opens the app
- **THEN** the page SHALL carry `user_preferences` and no `setup_status`
- @e2e exclude covered by DashboardControllerTest::testAStaffMembersPageCarriesPreferencesAndNoSetupStatus (phpunit)
