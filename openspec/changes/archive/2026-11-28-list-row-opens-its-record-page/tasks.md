# Tasks: list-row-opens-its-record-page

- [x] 1. `recordPageForRow()` finds the other page that is the row's collection's record page, and `ContributionPage.select()` opens the row there.
  - Files: src/shared/openRecord.js, src/site/pages/collections/ContributionPage.vue
  - Test: tests/open-record.spec.mjs ("a list row opens its collection's record page when that is another page of the app", "the page opens a chosen row on the other page's record route")
- [x] 2. Live: as an external assessor on the esdoornveen portal, a "Met u gedeeld" row opens the share page with that share's entries (learniq live lane, mbo-assessor-flows / mbo-trainer specs).
  - Live 28 Nov 2026 on a sandbox Nextcloud 34.0.6 (MariaDB, php -S) with OpenRegister main 90e8e364, portaliq and learniq development, mbo example set, portal esdoornveen: learniq's `tests/e2e/mbo-assessor-flows.spec.ts` passed 4/4 (AUDIENCE_FLOW_PORTAL=esdoornveen), plus a local walk not committed: from the assessor's overview, choosing the share's row under 'Gedeeld met u' opened `eaShare/<that share>` reading 'U heeft toegang tot en met 30 juni 2099' with only the selected entry 'Werkplekopdracht: meterkast vervangen' (the left-out entry absent).
