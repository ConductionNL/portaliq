# Tasks: a-row-may-carry-a-line-above-its-title

- [x] **T1**: `weekdayDay`/`isToday` in `dates.js`, `overlineOf` and `statusText` in `displays.js`; `DateRows.vue` draws the line above the title; "Today" in the mijn strings.
  - node `tests/site-school-displays.spec.mjs`.
- [x] **T2**: `DisplayKeys` keeps `overlineDateField`, `overlineFields` and `statusLabels`; the register documents them.
  - PHPUnit `DisplayKeysTest::testStatusLabelsKeepAWordPerValue`, `testRowsKeepTheLineAboveTheTitle`.
- [x] **T3**: live: Fenna de Jong's overview on Mijn Zuiddrecht (learniq vo set) shows "Huiswerk en toetsen" as rows beside board vaartveld/MyOverview.
- [x] **T4**: `openspec validate a-row-may-carry-a-line-above-its-title --strict`
