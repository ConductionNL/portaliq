# Tasks: case-outcome-block

- [x] **T1**: `CitizenCase.vue` renders only the outcome for `display: outcome` (`outcomeOnly`).
  - node `tests/zuiddrecht-resident-boards.spec.mjs` ("the case screen with display outcome").
- [x] **T1b**: `BoardKeys::citizenCaseKeys` keeps `display: outcome` (the server dropped it, so the block rendered the full screen live).
  - PHPUnit `BoardKeysTest::testACaseScreenMayBeTheOutcomeOnly`.
- [x] **T1c**: `Outcome` in the site bundles (en, nl): on a contributed page the case screen reads the collections translator, which fell back to the English key.
- [x] **T2**: `openspec validate case-outcome-block --strict`.
