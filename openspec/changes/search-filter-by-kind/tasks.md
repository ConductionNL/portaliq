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

- [ ] 3.1 Live check after merge on the dev instance: one search filtered to each kind; record the counts.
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
- [ ] 3.2 (run once for the whole branch, not per change) `TMPDIR` set to a sibling directory beside the clone. Before push, once:
  `COMPOSER_PROCESS_TIMEOUT=0 composer check:strict`, then `npm run lint`, `npm run format`,
  `npm run check:l10n-js`, `npm run check:schema-l10n`, `npm run check:manifest`, `npm run check:specs`
  and `npm run build:site`, plus any other leg `code-quality.yml` requires. Then hydra's
  `scripts/run-hydra-gates.sh --base origin/development`; count the gates that ran. Project coverage of
  the added statements: no coverage driver runs locally, so take the base percentages from the last green push run on `development`, intersect its clover uncovered lines with the lines you add, and say in the PR body that the number is arithmetic, not a local green.
- [ ] 3.3 (not run: this branch carries several changes and opens no PR) One PR, `--base development`. Merge, never rebase. No `Co-Authored-By`. Done means merged on
  `development` with CI green. 6.30 then reads `yes` (build), and `production` only with a store release.
