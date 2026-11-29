# Tasks: dated-row-title-template

- [x] **T1**: `DisplayKeys` keeps a dated row's `titleTemplate` over projected fields, and only a dated row's.
  - PHPUnit `DisplayKeysTest::testADatedRowKeepsATitleTemplateOverProjectedFields`
- [x] **T2**: `dateRows()` titles a row by its filled template, else by its joined title fields.
  - `node --test tests/site-school-displays.spec.mjs` ("a dated row with a titleTemplate reads as one sentence")
- [x] **T3**: live: learniq's "Je begeleiders" on Esdoornveen reads "Petra Bakker" (sandbox Nextcloud 34.0.6, MariaDB, OpenRegister main, this branch, learniq development with the learniq declaration).
