# Tasks: search-sort-by-relevance

## The block

- [x] **T01**: `sortOptions()` adds "Meest relevant" when there is a term, and a new search with a term defaults to it; `buildRequestUrl()` adds `_fuzzy=true` for a `_relevance` order (REQ-SSR-001). Verification: Vitest on `federatedSearch.js` and the block.
- [x] **T02**: The applied-order check, the fallback search, and the one-time message (REQ-SSR-002). Verification: Vitest with a response lacking `@self.relevance`.
- [x] **T03**: The visually hidden match description (REQ-SSR-003). Built; the Playwright reading waits on T04. Verification: the Playwright spec reads the accessible description.

## End to end

- [x] **T04**: `tests/e2e/search-sort-by-relevance.spec.ts` on an instance with `pg_trgm` and local publications only (the case that works without the opencatalogi sibling half) (REQ-SSR-001). Verification: the first result for the seeded term is the matching publication, not the newest.
  - Run live 25 Nov 2026 on a sandbox Nextcloud 35.0.3 on MariaDB (not PostgreSQL, so not yet the `pg_trgm` instance this task names): `tests/e2e/search-sort-by-relevance.spec.ts` 4 passed (REQ-SSR-001 x3, REQ-SSR-004), 1 skipped (REQ-SSR-005 needs `E2E_CONTAINER` and opencatalogi). Left open for the PostgreSQL run.
  - Run live 25 Nov 2026 on a sandbox Nextcloud 34.0.6 on PostgreSQL 16 with `pg_trgm` (OpenRegister main, portaliq development, seed `tests/e2e/fixtures/seed-cms.sh`): 4 passed (REQ-SSR-001 x3, REQ-SSR-004), 1 skipped (REQ-SSR-005: no `E2E_CONTAINER`, no opencatalogi). OpenRegister's own ranking on that database: `_search=contct&_fuzzy=true&_order[_relevance]=DESC` on the `page` schema finds the `/contact` page with `@self.relevance` 50.

## Docs, strings and validation

- [x] **T05** (the block's labels and live-region sentences are Dutch only, as every string in `FederatedSearchBlock.vue` is today: "Meest relevant", "Sorteren op relevantie kan hier niet.", "Overeenkomst: {n} procent"; giving the block a translator is its own change; docs in `docs/operations/search-by-relevance.md`): The Dutch label "Meest relevant", "Sorting by relevance is not available here." in English and Dutch, "Match: {n} percent"; update the template comment at lines 130-137 so it no longer says relevance is absent; a docs note on what relevance ranks on. Verification: `npm run lint`, `test:l10n`.
- [x] **T06**: `openspec validate search-sort-by-relevance --strict`.

## Amendment, 2026-10-05: Woo capability programme (rows 6.14 and 6.17)

Build rules: `openspec/woo-build-rules.md`. A test marked **fails today** must be run
on `origin/development` first and seen red; put the failing line in the PR body.

- [x] **T07**: `buildRequestUrl()` sends `_fuzzy=true` for every non-empty term (REQ-SSR-004).
  Verification: **fails today**, node test `tests/federated-search.spec.mjs`
  `a term always asks for fuzzy matching` and `no term sends no fuzzy flag`.
- [x] **T08**: `lib/Service/Search/SuggestionWordList.php` builds the per-portal word list from the
  anonymous public search (titles and summaries only), refreshed by a daily `TimedJob`, stored per
  portal in app data. `lib/Service/Search/SpellingSuggester.php` picks the correction by the
  REQ-SSR-005 rule and checks it returns results (REQ-SSR-005). Verification: **fails today**
  (classes absent), `tests/Unit/Service/Search/SpellingSuggesterTest.php`
  `testASummaryWordGetsASuggestion`, `testAShortWordAllowsOneEdit`,
  `testNoSuggestionThatFindsNothing`, `testTheMoreFrequentWordWinsATie`; and
  `SuggestionWordListTest::testADraftNeverReachesTheList`, built on a search double whose
  signature matches the real anonymous search path.
- [x] **T09**: `SearchSuggestController::suggest()` on GET `/api/site/search/suggest` with
  `#[PublicPage]`, `#[NoCSRFRequired]` and `#[AnonRateLimit]`; the block calls it under three results
  and renders the link in the live region (REQ-SSR-005). Verification: gate route-auth green;
  `tests/Unit/Controller/SearchSuggestControllerTest.php` `testTheRouteAnswersSuggestionAndCount`;
  node test `tests/federated-search.spec.mjs` `fewer than three results asks for a suggestion`.
- [x] **T10**: Export the ranking declaration from `federatedSearch.js`, make `buildRequestUrl()` read
  it, and render "How search ranks" in the portal admin from it (REQ-SSR-006). Verification: node test
  `the request follows the ranking declaration` (change the declaration in the test, the URL
  changes) and `the explanation is rendered from the declaration`.
  Built: T08 reads the public search through `AnonymousPublicationSearch` (OpenCatalogi's federation
  endpoint called on this instance with no session, the path the block uses); `SuggestionWordList`
  also skips a row that says it is unpublished or withdrawn, and stores the list per portal in app
  data; `SuggestionWordListJob` rebuilds it daily. T09 adds the route to `openapi.json`; the block
  asks under three results and shows the link inside its live region. T10's "How search ranks" is a
  section of the portal's Instellingen tab (`PortalSearchRanking`), in English and Dutch.
- [x] **T11**: e2e `tests/e2e/search-sort-by-relevance.spec.ts` gains: a misspelt title is found, and a
  misspelt summary word gets a suggestion that finds results (REQ-SSR-004, REQ-SSR-005). Live check
  after merge on the dev instance: record one suggestion and its result count.
  - Run live 25 Nov 2026 on the PostgreSQL 16 + `pg_trgm` sandbox (Nextcloud 34.0.6, OpenRegister main, opencatalogi and portaliq development), `E2E_CONTAINER` set: the whole spec 5 passed, twice. The REQ-SSR-005 seed now creates the publication as a draft and moves it submit, approve, publish (OpenRegister refuses `published` on create: `lifecycle-invalid-initial`; opencatalogi requires review). Recorded suggestion: `GET /api/site/search/suggest?portal=open-tilburg&q=hondenbelasing` answers `{"suggestion":"hondenbelasting","results":1}`. The word-list job needs `overwrite.cli.url` to name the instance's real port, or its loopback reads nothing.
- [x] **T12**: Before push, once: `COMPOSER_PROCESS_TIMEOUT=0 composer check:strict`, then
  `npm run lint`, `npm run format`, `npm run check:l10n-js`, `npm run check:schema-l10n`,
  `npm run check:manifest`, `npm run check:specs` and `npm run build:site`, plus any other leg
  `code-quality.yml` requires. Hydra's `scripts/run-hydra-gates.sh --base origin/development`, gates
  counted. `TMPDIR` a sibling of the clone; PHPUnit judged by the `Tests:` line with `--no-coverage`;
  coverage of added statements projected. One PR, `--base development`, merge never rebase, no
  `Co-Authored-By`. Done means merged on `development` with CI green: 6.14 then reads `yes` (build)
  for titles and the suggestion, 6.17 reads `yes` (build), and `production` only with a store
  release. Say in the PR body that fuzzy matching of summaries and document text waits on an
  OpenRegister change that no plan entry carries.
  - Run 28 Nov 2026 on `development` (e54e1ad2 tree, before CI): `check:specs`, `check:schema-l10n`, `check:l10n-js`, `check:manifest`, `build:site` and `npm run lint` (0 errors) pass, after #2881 (Den Haag pins back to thematiq's mapping; three `portalAction` strings translated); `composer check:strict`: PHPUnit 6700/0 failures, phpstan OK, phpmd 85 older findings (StaticAccess, complexity, coupling), psalm not runnable on PHP 8.3.6 (needs 8.3.16). Still red, so not ticked: `npm run format` (Prettier reports 248 files tree-wide), phpmd, hydra gate-23 (`lib/Kernel/Contracts/AuditTrailServiceInterface.php`), and CI's PHPUnit jobs until a run on #2882-#2885 confirms the OpenRegister drift fixes.

  - Run once 30 Nov 2026 on `development` 4aa35198 (every T01-T11 PR merged long before), by help-portaliq-4 at archive: `composer check:strict` psalm and phpstan clean, PHPUnit 6884 OK (phpcs and phpmd red only in `lib/` files this change does not touch, inherited); `npm run lint` 0 errors; `npm run check:l10n-js`, `check:schema-l10n`, `check:manifest` pass; `npm run build:site` 0; `npm run format`: 10 files flagged, one of them (`ContactForm.vue`, from #3146) formatted in this PR, the 9 others inherited; `run-hydra-gates.sh --base origin/development`: 86 of 86 applicable gates ran, 7 failed (gate-7, -23, -26, -46, -49, -51, -54), none in this change's files or anchors. The change is archived with its spec synced (6 REQ-SSR into `openspec/specs/portal-federated-search`).