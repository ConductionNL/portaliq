# Tasks: rows-on-a-band

- [x] **T01**: `rowBandsOf()`, `toneOfRow()` and `runsFor(…, rowBands)` (REQ-ROB-001): node `tests/site-grid.spec.mjs`
- [x] **T02**: WidgetGrid paints a toned run edge to edge, App hands the bands to the main region only: node `tests/site-grid.spec.mjs`
- [x] **T03**: Register `page` 0.9.0 `body.bands`, CmsReader serves it: PHPUnit `CmsReaderTest::testAGridPageServesItsRowBands`, `PortaliqRegisterConfigTest`
- [x] **T04**: Example site `mijn-zuidwaard` start page, nl and en; the outline sign-in card takes the page ground instead of transparent, so it stays white on the band
- [x] **T05**: Live: Mijn Zuidwaard's welcome and sign-in card stand on the light band, edge to edge, as board zuidwaard/PtStart. NC 34 + PostgreSQL 16, Chromium 1440: one band (rows 0 to 3: heading, paragraph, list, link, sign-in), ground rgb(232, 237, 246) spread to both edges, sign-in card rgb(255, 255, 255), the services below on the page ground, 0 page errors. The en page carries the same `bands` (served by `/api/content/page`)
