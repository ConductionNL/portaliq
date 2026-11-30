# Tasks: portal-public-search

> Public portal search over OR object search, with facets and file text
> (ADR-032 `kind: mixed`). Checkbox budget: 5 tasks × 2 = 10 unindented
> `- [ ]` lines (cap 20).
>
> ⛔ BLOCKED ON `openregister/openspec/changes/rbac-default-authenticated`.
> Task 1 grants anonymous read to four schemas. While OR's default for an
> UNMARKED schema is still fail-open, shipping this makes the other 321
> unmarked schemas searchable anonymously too. Order is not a preference here.

## Implementation Tasks

### Task 1: Grant the `public` read group to the CMS schemas
- **spec_ref**: `openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-not-return-what-the-caller-may-not-read`
- **files**: `lib/Settings/portaliq_register.json`, `tests/Unit/Settings/RegisterAuthorizationTest.php`
- **acceptance_criteria**:
  - `page`, `menu`, `glossaryTerm`, `portal` each declare a `read` rule for group `public`; every OTHER schema in the register declares its authorization explicitly rather than relying on a default
  - A test asserts the rule PER SCHEMA by name, not by counting — a count passes while the wrong four are marked
  - `portalSession`, `portalAccount`, `portalSubmission`, `portalMessage`, `portalAuditEntry` are asserted NOT public. These carry visitor identity and submissions; they are the rows that must never appear in a public search, and the assertion exists so a later edit cannot quietly add them
  - The rule is `read` only — no anonymous write is granted anywhere
- [x] Implement — the register already carries the rules: `page` (public only when `status` is `published`), `menu` and `glossaryTerm` read `public`, and every one of the 65 schemas declares its own authorization block. `portal` stays staff-only: no public page reads a portal row through OpenRegister's RBAC, and the 29 Nov decision on `rbac-default-authenticated` (option a) narrows the public set to what a public controller actually reads; a builder can open it later in its own PR.
- [x] Test — `tests/Unit/Settings/RegisterAuthorizationTest.php`: the public read set pinned by schema name (`glossaryTerm`, `menu`, `page`), the page rule admits only published pages, the visitor identity and submission schemas (`portalSession`, `portalAccount`, `portalSubmission`, `portalMessage`, `portalAuditEntry`, `portalOidcState`, `portalIntakeSubmission`) readable and exportable by no broad group, every schema carries its own block and the register-level block opens no public read. The existing guard keeps every write off broad groups.

### Task 2: The portal-scoped search endpoint
- **spec_ref**: `openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content`
- **files**: `lib/Controller/ContentController.php`, `lib/Service/PortalSearch.php`, `appinfo/routes.php`, `tests/Unit/Service/PortalSearchTest.php`
- **acceptance_criteria**:
  - One delegation to `searchObjectsPaginated()` with `_rbac: true`, `_multitenancy: true`, `_content_search: true`; NO visibility logic in Portaliq
  - Scoped to the resolved portal, and to published status, as two independent filters
  - An unresolved portal returns the byte-identical shared 404
  - `#[PublicPage]` + `#[AnonRateLimit]` + a hard result cap; audience in the cache key
- [x] Implement — `GET /api/content/search` (`ContentSearchController::search`, `PortalSearch::search`): one `searchObjectsPaginated()` with `_rbac` and `_multitenancy` on and `_content_search: true`, after `setRegister('portaliq')` / `setSchema('page')`; `portal` and `status: published` are two plain filters beside RBAC. Scoped to `page` only, which declares its own read rule (published rows for `public`), so OpenRegister's default for an unmarked schema never comes into it and the search does not wait on `rbac-default-authenticated`'s flip (openregister#11461); widening the schema set (task 6) does. The content gate's shared 404 and 401/403, 503 `search_unavailable` for a search that cannot run, at most 50 rows and page 50, a 200-character term, `#[AnonRateLimit(60/60)]`; public cache only without a bearer and without a Nextcloud user. Live run of `tests/e2e/site-search.spec.ts` (now un-fixme'd except the facet scenario): not run here.
- [x] Test — `tests/Unit/Service/PortalSearchTest.php` (one delegation with RBAC, multitenancy and file text; the two filters; register and schema scope, and the schema's read rule pinned; row mapping; the caps; empty term costs no query; failure is null, not empty) and `tests/Unit/Controller/ContentSearchControllerTest.php` (shared 404 byte-identical to news, gate 401, 503, cache headers per audience).

### Task 3: Facets, computed after RBAC
- **spec_ref**: `openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set`
- **files**: `lib/Service/PortalSearch.php`, `tests/Unit/Service/PortalSearchTest.php`
- **acceptance_criteria**:
  - Buckets come from OR's `_facets`; the available fields from `_facetable`, so the rail cannot go stale against a changed schema
  - A test proves a facet count NEVER includes rows the caller may not read — asserted on the number, since this leak is a count rather than content
  - Applying a facet narrows the result set, and the unfiltered count is asserted in the same test
- [x] Implement — `PortalSearch` asks `_facets: extend` and `_facetable: true` and answers a `facets` rail: `kind` (from OR's `@self.schema` bucket) and every property OR lists in `facetable.object_fields` for this caller (the page schema marks none today, so the rail is the kind until task 6). OR computes facet counts over the query alone (`QueryHandler::withFacets` passes the count query, not the call's flags; `MagicSearchHandler::buildFilteredQuery` reads `_rbac`/`_multitenancy` from it, default on), so the query now carries `_rbac: true` and `_multitenancy: true` itself. A bucket is never above the answer's RBAC-scoped total. `kind` is a request parameter of `GET /api/content/search`; a kind the search does not hold answers nothing without a query. Property facet filters join with task 6's audience and year.
- [x] Test — `tests/Unit/Service/PortalSearchTest.php` (facets asked with RBAC in the query; the rail is the kind plus facetable properties only; a bucket of 7 over a readable total of 2 is shown as 2, asserted per bucket; applying `kind` narrows with the unfiltered count in the same test; malformed facets give an empty rail) and `tests/Unit/Controller/ContentSearchControllerTest.php` (`kind` reaches the search).

### Task 4: File-text hits, attributed to the owning object
- **spec_ref**: `openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files`
- **files**: `lib/Service/PortalSearch.php`, `tests/e2e/fixtures/seed-search.sh`, `tests/e2e/site-search.spec.ts`
- **acceptance_criteria**:
  - A fixture carries a term that exists ONLY inside an attached file's extracted text, so the test cannot pass on field matching
  - The result is the owning OBJECT with its route, never a naked chunk
  - A file attached to an object the caller may not read yields no hit — file text must not route around object visibility
- [x] Implement — `PortalSearch` already asks `_content_search: true` inside the one RBAC-scoped delegation; OpenRegister's `ContentSearchHandler` resolves each chunk to its owning object under RBAC and multitenancy and appends only owners the caller may read, so a file on a draft or unreadable page yields nothing and portaliq keeps no file rule of its own. A result found through a file now names it: `matchedFile` (the base name of OpenRegister's `@self.matchedFile`, capped at 255 characters); the file id, an archive member path and chunk fields (`text_content`, `score`) never reach the answer, and a hit whose owner has no route is dropped, never answered as a naked chunk.
- [x] Test — `tests/Unit/Service/PortalSearchTest.php` (a file hit is the owning page with its route and file name only; a routeless file hit is not answered; the name is its base name, odd or empty names left out, long ones capped; a file on an unreadable page: content search runs under RBAC with `_rbac` in the query and the published filter, and an empty answer stays empty). The live half is `tests/e2e/site-search.spec.ts` S27 with `tests/e2e/fixtures/seed-search.sh` (written, runs in nightly).
- **written 28 Nov**: `tests/e2e/fixtures/seed-search.sh` makes a published and a draft page on the portal, attaches a text file to each with a term found nowhere else, asks OpenRegister to extract both, and prints `PORTALIQ_E2E_FILE_TERM` and `PORTALIQ_E2E_HIDDEN_FILE_TERM`; `site-search.spec.ts` gains the refusal half (the draft page's term finds nothing). Not run: the endpoint (task 2) is not built, and the task stays blocked on OpenRegister's `rbac-default-authenticated`.

### Task 5: The search UI in the site renderer
- **spec_ref**: `openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set`
- **files**: `src/site/components/SiteSearch.vue`, `src/site/App.vue`, `tests/e2e/site-search.spec.ts`
- **acceptance_criteria**:
  - Reached from the header on every page; results and facet rail render from the API response with no client-side filtering (a client filter would imply the server sent rows it should not have)
  - Empty state distinguishes "no results for this term" from "search is unavailable" — a broken deployment must not read as an empty portal
  - Keyboard reachable and axe-clean at serious/critical, like every other portal surface
- [x] Implement — the header's search box already sends every term to the portal's search route; a portal that authored a page there keeps it, and a portal without one now gets the generated search page (`src/site/lib/siteSearch.js`, the `generatedSearch` branch in `src/site/App.vue`, an `h1` and the shared `FederatedSearchBlock` over `/api/content/search?portal=<slug>`) instead of "not found". The block is the site's one search UI, so the look, the keyboard order and its axe-checked markup are the existing ones; it now reads the content search's answer: the rail list (`toBuckets`), a page row's title, summary and in-portal `route` (only a path on this portal, never an outside address) and the file it was found in ("Gevonden in <file>"). Results and buckets come from the answer, nothing is filtered in the browser. The content search answers in one order, so the generated page sets `hideSort` (new prop) and never asks a relevance order first. "Nothing found" (board ZoekenGeenTreffers) and "search is not available" stay two different states; a broken page read (not a 404) stays the site's error, never a search page. A separate `SiteSearch.vue` was not written: it would be a second search UI beside the board-matched one.
- [x] Test — `tests/site-search-page.spec.mjs` (`npm run check:site-search-page`, in `check:specs`): endpoint with the portal, request carries the kind as a plain parameter, the rail list read as buckets beside the two older dialects, a content row keeps route and matched file while a publication row gets neither, only a portal path is a route, the generated page shows only on a 404 of the search route, its options and its strings in both dictionaries. `tests/federated-search.spec.mjs` unchanged and green. Live: `tests/e2e/site-search.spec.ts` 'the header search lands on the portal search page with the page found' (written, runs in nightly; skips itself when the seeded portal authored its own search page).
- **written 21 Nov**: `tests/e2e/site-search.spec.ts` covers S23 to S28 from the spec's scenarios against the proposed `GET /api/content/search` (the file says the address and keys are a proposal). It is `describe.fixme` until task 2 lands, and S27 waits on `tests/e2e/fixtures/seed-search.sh`. Not run.

### Task 6: School news and documents in the public search (added 8 October)
- **spec_ref**: `openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets`
- **files**: `lib/Settings/portaliq_register.json`, `lib/Service/PortalSearch.php`, `tests/Unit/Service/PortalSearchTest.php`
- **acceptance_criteria**:
  - `newsItem` and `media` get the `public` read rule only for rows whose audience is public (a property rule, asserted per schema by name)
  - Facets kind, audience and publish year; a group or signed-in row is never counted
  - The school examples of wilgenboom and vaartveld find their news and the school guide
- [ ] Implement
- [ ] Test

