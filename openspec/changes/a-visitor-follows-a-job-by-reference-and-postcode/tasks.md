# Tasks: a-visitor-follows-a-job-by-reference-and-postcode

- [x] **Task 1**: `ReferenceLookup` checks the input (reference, Dutch postcode, app id), asks the provider's `lookupByReference` and keeps title, facts and sections — PHPUnit `ReferenceLookupTest`
- [x] **Task 2**: `GET /api/content/lookup` (`ContentLookupController::show`): public, gated, rate limited, brute-force throttled on a miss, one 404, `no-store`
- [x] **Task 3**: Site widget `nlLookupAnswer` (registry, loader, labels, coverage, host props) — node `tests/site-lookup-answer.spec.mjs`
- [x] **Task 4**: Example site `mijn-zuidwaard`: the lookup block on the start page and `/stand-van-je-klus`, nl and en — PHPUnit `MijnZuidwaardSiteTest`
- [ ] **Task 5**: Live: ZI-2026-0917 with 2999 DA on Mijn Zuidwaard shows Wilma Brands' project; a wrong postcode shows "nothing found"
