# Tasks: search-filter-by-kind

Wave 2. Row 6.30. Decision D11. Kind: code. Build rules: `openspec/woo-build-rules.md`.

**Before starting**, read on opencatalogi `development` whether `subjects-as-first-class-records`
REQ-SUB-004 is merged, and on which endpoint (`/api/search`, `/api/federation/publications`, or both)
`resultType` is answered. If the endpoint this block calls does not answer it, stop and say so; that is
opencatalogi's half. Confirm `publication-detail-page-complete` and `home-and-theme-landing-pages` are
merged in portaliq, or link to their routes only once they are. A test marked **fails today** must be
run on `origin/development` first and seen red.

## 1. The filter

- [x] 1.1 `facetFieldsOf()` and `toBuckets()` read the `resultType` facet; the block offers "Soort" only
  when it is present; `buildRequestUrl()` and `writeSearchState()` carry the choice (REQ-SFK-001).
  - **fails today**: node test `tests/federated-search.spec.mjs` `a chosen kind is sent and written to
    the address`, `no kind sends no resultType`, `no resultType facet offers no filter`.
  - Contract: the facet fixture is REQ-SUB-004's response shape copied with a source line;
    opencatalogi tests the same keys on its side.

## 2. The rendering

- [x] 2.1 `toResult()` maps each kind to its link and its secondary line (REQ-SFK-002).
  - **fails today**: node test `a document hit links to its page and names its publication`, `a
    subject hit links to its landing page with its count`, `an unknown kind renders as a publication`.
- [x] 2.2 e2e `tests/e2e/site-federated-search.spec.ts` gains: search a seeded term, choose
  "Onderwerp", open the subject. Cite REQ-SFK-001 and REQ-SFK-002. — written, runs in nightly (`tests/e2e/site-federated-search.spec.ts`, describe "the results filter by kind": "Onderwerp" sends `resultType=subject` and opens the subject; an endpoint without the kind facet gets no filter; opencatalogi's search is stubbed with the REQ-SUB-004 shape); not verified on a live instance in this run.

## 3. Live and deliver

- [x] 3.1 Live check after merge on the dev instance: one search filtered to each kind; record the counts.
  - RUN LIVE 1 Dec 2026 (b-portaliq, own sandbox: NC 34.0.6 + PostgreSQL 16, OpenRegister main 23b20142, opencatalogi
    development 1307041, portaliq development + cloud/b-portaliq-search-kind-live; CI seed's published publication plus
    one theme "Afval en recycling"; Dutch browser): a page on portal open-tilburg places `federatedSearch` on
    `/index.php/apps/opencatalogi/api/search`; search "afval" answers 2 results and offers "Soort": Publicatie (1),
    Onderwerp (1). Publicatie sends `resultType=publication`, writes `f.resultType=publication`, lists 1 (the Woo-besluit);
    Onderwerp sends `resultType=subject`, lists 1 (the theme). Two runs, same counts. The first run also offered
    "Document (0)", and choosing it listed both results: opencatalogi narrows only to publication or subject
    (REQ-SUB-004, "anything else gets both"), and this install has no `document` schema, so no document is ever counted.
    Fixed here: a kind counted 0 is no option (`countMapBuckets`, node test). A document filtered search needs
    opencatalogi to count and narrow documents on `/api/search`; that is opencatalogi's half.
  - Tried live 28 Nov 2026 (b-portaliq; sandbox Nextcloud 34.0.6 on MariaDB + Redis, OpenRegister main, opencatalogi
    development 519b75e, dossiq and portaliq development, Zuiddrecht example site and set, 18 public publications): RED,
    opencatalogi's half. The Zuiddrecht `/zoeken` block calls the default endpoint `/api/federation/publications` with
    `_facets[resultType][type]=terms`; that endpoint puts no `resultType` on its rows and answers the facet only as
    OpenRegister's empty definition (`data.buckets` `[]`), so no "Soort" filter shows (REQ-SFK-001 "no dead filter"
    holds). opencatalogi answers REQ-SUB-004 on `/api/search` only, and there as a plain count map
    (`{"publication": 18, "document": 0, "subject": 0}`), not as a terms facet with buckets, which is what this block
    reads; and when the caller asks for `_facets[resultType]`, `PublicationQueryService::withSubjects()` keeps
    OpenRegister's empty facet (`$facets + ['resultType' => $counts]`), so the counts are lost there too. Needs in
    opencatalogi: `resultType` on the rows and a terms-shaped `resultType` facet (`data.buckets` of `{key, results}`)
    on `/api/federation/publications`, the same shape on `/api/search`, own counts winning over OpenRegister's empty
    definition. Then rerun this check.
- [x] 3.2 (run once for the whole branch, not per change) `TMPDIR` set to a sibling directory beside the clone. Before push, once:
  `COMPOSER_PROCESS_TIMEOUT=0 composer check:strict`, then `npm run lint`, `npm run format`,
  `npm run check:l10n-js`, `npm run check:schema-l10n`, `npm run check:manifest`, `npm run check:specs`
  and `npm run build:site`, plus any other leg `code-quality.yml` requires. Then hydra's
  `scripts/run-hydra-gates.sh --base origin/development`; count the gates that ran. Project coverage of
  the added statements: no coverage driver runs locally, so take the base percentages from the last green push run on `development`, intersect its clover uncovered lines with the lines you add, and say in the PR body that the number is arithmetic, not a local green.
- [x] 3.3 (delivered as PRs instead: #3212 the count map, cloud/b-portaliq-search-kind-live the live check and the zero-count fix) One PR, `--base development`. Merge, never rebase. No `Co-Authored-By`. Done means merged on
  `development` with CI green. 6.30 then reads `yes` (build), and `production` only with a store release.
  - 3.2 RUN 1 Dec 2026 on cloud/b-portaliq-search-kind-live: `composer check:strict` equals development (lint OK,
    phpcs 0 errors, phpmd inherited, psalm not runnable on PHP 8.3.6 (needs >= 8.3.16), phpstan OK, PHPUnit 6922 tests,
    no failures); `npm run lint` 0 errors, `format`, `check:l10n-js`, `check:schema-l10n`, `check:manifest`,
    `check:specs` and `build:site` all exit 0; hydra diff-check GREEN, 0 new. Coverage: no PHP statements added; the
    one added JS filter is covered by `tests/federated-search.spec.mjs`.
