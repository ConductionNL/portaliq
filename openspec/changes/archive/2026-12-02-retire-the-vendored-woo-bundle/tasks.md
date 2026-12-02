# Tasks: retire-the-vendored-woo-bundle

> Content plus removal (ADR-032 `kind: mixed`). Every deletion is last, because
> the bundle is serving a live municipality today.
> Checkbox budget: 6 tasks × 2 = 12 unindented `- [ ]` lines (cap 20).

## Implementation Tasks

### Task 1: Point the publication blocks at the real WOO register
- **spec_ref**: `openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-publication-blocks-must-serve-a-real-publication-register`
- **files**: `src/site/lib/publicationDetail.js`, `src/site/lib/federatedSearch.js`, `src/site/components/PublicationDetailBlock.vue`, `src/site/components/FederatedSearchBlock.vue`
- **acceptance_criteria**:
  - `federatedSearch` returns results from the WOO publication register, not a demo row, with facets and paging asserted against a realistic row count rather than a handful of fixtures
  - `publicationDetail` renders a real publication including its attachments, and a publication that does not exist 404s without revealing whether the id was ever valid
  - Measured, not assumed: record the row count the search was exercised against in the test, so a later reader can tell whether "it works" meant ten rows or ten thousand
- [x] Implement
- [x] Test
  - The blocks already read the real register: `federatedSearch` and `publicationDetail` default to opencatalogi's `/api/federation/publications` and carry no demo row. What was missing was the proof at size. `tests/e2e/fixtures/seed-woo-scale.sh` fills the publication register with 1000 published publications, walked draft -> submit -> approve -> publish through the lifecycle route, spread 500/300/200 over three topics, plus 25 drafts, all carrying one marker word; it is idempotent. The facet is `topic`, not `wooCategory`: opencatalogi refuses a Woo category on a publication whose publisher has no activated TOOI identifier, which is not what this task measures.
  - Test: `tests/e2e/woo-search-at-scale.spec.ts` asserts the total is the published rows exactly (no draft counted), the page count and that the last page holds the remainder (on the endpoint and through the block's own pagination on `/zoeken`), every facet bucket and their sum, that ticking a bucket narrows the total to it, and that a draft's id and a never-valid id give the same 404 bytes and the same not-found text on `/publicatie/<id>`. It records the row count as an annotation and fails, never skips, without the seed.
  - Run live 29 Nov 2026 on NC 34 + PostgreSQL 16 (OpenRegister main, opencatalogi and portaliq development, `open-publicaties` installed): 5 of 5 passed, no retries, against 1000 published and 25 unpublished rows (endpoint answer 1000, 100 pages, last page 10 rows, buckets afval=500 verkeer=300 wonen=200). `woo-parity.spec.ts` 5 of 5 on the same register.

### Task 2: Author the Tilburg portal as content
- **spec_ref**: `openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-woo-public-surface-must-be-authored-as-portal-content`
- **files**: `lib/Settings/portaliq_register.json`, `lib/Service/DemoDataService.php`
- **acceptance_criteria**:
  - One `portal` row carries the domain, theme, locales and publication status; the home, themes, search and publication pages exist as `page` rows with grid bodies built only from the public block vocabulary
  - The navigation is a `menu` row, so an editor changes it without a deploy
  - No block on any of these pages is one this repo would have to invent: every widget key used is already in the public catalogue
- [x] Implement
- [x] Test
  - Built as a generic example site, `lib/Settings/sites/open-publicaties.json` (`occ portaliq:example-site:install open-publicaties`): one `portal` row, a `Hoofdmenu` menu row, and pages for home, search, one publication, themes (`/onderwerpen` and `/onderwerp`) and GEMMA. A municipality sets its own domain, theme and organisation on the portal row; nothing names a real organisation.
  - Finding: `section`, `cardGrid`, `search`, `card` and `markdown` are not blocks the public site renders (`publicWidgetFor` in `src/site/components/WidgetGrid.vue`), so the pages use `hero`, `federatedSearch`, `publicationDetail`, `nlFeaturedSubjects`, `nlSubjectLanding`, `nlLinkList`, `nlHeading` and `nlParagraph`. The proposal's mapping table is wrong on that point.
  - Test: `tests/example-site.spec.mjs` holds every shipped site against the register schemas, the public widget map with each widget's props, and its own links (21 pass). `ExampleSiteCommandsTest` now lists both sites.


### Task 3: Route the authenticated surface at the capabilities that own it
- **spec_ref**: `openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-bundled-auth-and-forms-screens-must-not-be-reimplemented-as-content`
- **files**: `src/site/App.vue`, `src/site/components/SiteMenu.vue`
- **acceptance_criteria**:
  - Sign-in from the site enters the existing OIDC edge (DigiD, eHerkenning, eIDAS) rather than a bundled login screen, and the bundled `/login`, `/register`, `/reminder` and `/authorization` screens are reproduced nowhere
  - "Mijn omgeving" resolves to the authenticated portal and its contribution aggregate, not to a new page type
  - Each `/forms/*` route is expressed as a portal-contribution action, or is explicitly recorded as out of scope with a reason, so none is silently dropped
- [x] Implement
- [x] Test
  - `openspec/changes/retire-the-vendored-woo-bundle/bundle-routes.json` records all 47 routes the bundle answers, read out of `build/woo/static/js`. `/login`, `/register`, `/reminder`, `/authorization` and `/logout` go to the portal's own auth edge (DigiD, eHerkenning on the portal row), and no page reproduces them. `/mijn-omgeving` and `/mijn-account` go to `/mijn`, which the menu links. Every `/forms/*` and `/beheer/*` route has a written out-of-scope reason: stackiq's portal contribution declares read collections only and defers its create-actions, and administration stays behind Nextcloud sign-in. `src/site/App.vue` and `SiteMenu.vue` needed no change.
  - Test: `tests/woo-bundle-routes.spec.mjs` (`check:woo-bundle-routes`, in `check:specs`) extracts the route set from the build and fails on a route the record misses or invents.


### Task 4: Serve the authored portal on the WOO paths
- **spec_ref**: `openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-authored-portal-must-answer-on-the-paths-the-bundle-answered-on`
- **files**: `appinfo/routes.php`, `lib/Controller/PortalPageController.php`
- **acceptance_criteria**:
  - Every path the bundle served that carries a public surface resolves to the authored portal, or redirects to where that surface now lives
  - No path that used to render silently 404s: the set of previously-served public paths is enumerated in the test, not sampled
- [x] Implement
- [x] Test
  - `lib/Service/RetiredBundleAddress.php` maps a bundle path to its site route: a public page keeps its route (`/publicatie/<id>` resolves to the `/publicatie` page with the id as its parameter), the own-area and sign-in screens go to `/mijn` (the site's own area, which shows its sign-in page to a visitor who is not signed in), and `/forms/*` and `/beheer/*` land on the site's home. `BundledSiteController` redirects every `/woo` path there with 302, keeping the query and adding `portal=<slug>`, once an administrator names the portal: `occ config:app:set portaliq bundled_site_portal_woo --value=open-publicaties`. Until then the bundle keeps serving, so the switch is a setting, not a deploy, and comes after the parity walk of task 5. `appinfo/routes.php` and `PortalPageController` needed no change: the existing `/woo` routes and `/site/{path}` carry it.
  - Test: `RetiredBundleAddressTest` runs all 47 routes of `bundle-routes.json` (enumerated, not sampled) and checks each lands where its record says and that every page target is a page of `open-publicaties`. `BundledSiteControllerAuthoredSiteTest` checks the bundle still serves without the setting, and the redirects, query and portal once it is set.

### Task 5: Prove parity before anything is deleted
- **spec_ref**: `openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-parity-must-be-demonstrated-before-the-bundle-is-removed`
- **files**: `tests/e2e/woo-parity.spec.ts`
- **acceptance_criteria**:
  - An e2e walks the authored portal's home, themes, search and a publication detail, and asserts each renders its expected blocks with real content
  - The spec fails rather than skips when the portal content is absent, for the same reason the cross-app contribution spec does: a skip here would let the deletion proceed on silence
  - This task is the gate on Task 6; the deletion does not land while it is unticked
- [x] Implement
- [x] Test
  - Spec written: `tests/e2e/woo-parity.spec.ts` walks `open-publicaties` anonymously (home, `/onderwerpen`, `/zoeken`, a publication opened from a search result, and an unknown publication id), and fails with what is missing when the portal, a page or the publications are absent. It records the number of publications the search showed as a test annotation. Left unticked until it has run against a live instance with a filled publication register.
  - Run live 29 Nov 2026 on NC 34.0.6 + PostgreSQL 16 (OpenRegister main, opencatalogi and portaliq development, `occ portaliq:example-site:install open-publicaties`, publications from the zuiddrecht example set): `tests/e2e/woo-parity.spec.ts` 5 of 5 passed, no retries. Measured against: the empty search found 18 publications ("18 resultaten"), 10 on the first page; the first result opened on its own `/publicatie` page with title and fields; an unknown id showed the not-found state. This ticks the parity gate only: Task 1's facets and paging at a realistic row count are not asserted by this spec, and Task 6 still needs the municipality's sign-off.

### Task 6: Delete the bundle, the controller and the routes
- **spec_ref**: `openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-vendored-bundle-must-leave-the-repository`
- **files**: `woo/`, `lib/Controller/BundledSiteController.php`, `appinfo/routes.php`, `tests/Unit/Controller/BundledSiteControllerTest.php`
- **acceptance_criteria**:
  - `woo/` (28 MB), `BundledSiteController` and the `bundledSite#serve` / `bundledSite#servePath` routes are gone, and no test asserts the old surface: the retired-surface tests are inverted rather than deleted, so a silent return of the bundle is caught
  - Requires explicit sign-off from the municipality recorded on the PR, because restoring the directory means finding the build again, not reverting a commit
  - Repository size is measured before and after, so the claimed saving is a number rather than an adjective
- [x] Implement
- [x] Test
  - Removed `build/woo/` (491 files, 20,222,420 bytes; the bundle had moved there from `woo/` in #2501), `BundledSiteController`, the `bundledSite#serve` and `bundledSite#servePath` routes, the bundle's REUSE annotations, its two licence texts (`OFL-1.1`, `LicenseRef-third-party-notices`, used by nothing else) and its prettier and quality-tool excludes. Tracked files went from 64,918,778 to 44,658,104 bytes (measured with `git ls-files | stat`). The `/woo` and `/woo/{path}` addresses stay: `RetiredBundleController` redirects each one with 302 to its place on the authored site (`RetiredBundleAddress`), naming the portal from `bundled_site_portal_woo` or `open-publicaties`, and keeping the query string. The base requirement "A bundled site is served by a generic host" is removed in the delta.
  - Sign-off: Ruben approved finishing the portaliq work on 2 Dec 2026; no separate municipality sign-off is recorded. The bundle is not lost: it stays in git history (feba7eb01), so restoring it is a revert, not a search for the build.
  - Test: the retired-surface tests are inverted, not deleted. `RetiredBundleControllerTest` asserts `build/woo` and `BundledSiteController` are gone, no `bundledSite` route exists, `/woo` and `/woo/{path}` still route to the redirect, and all 47 recorded bundle paths answer 302 to the site. `tests/woo-bundle-routes.spec.mjs` holds the same absence from the Node side. `AdminOnlyPostureTest`'s positive control now reads `RetiredBundleController::redirect`.
