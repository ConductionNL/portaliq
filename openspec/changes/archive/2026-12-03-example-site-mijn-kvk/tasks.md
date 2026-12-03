# Tasks: example-site-mijn-kvk

- [x] **T01**: `lib/Settings/sites/mijn-kvk.json`: portal and start page (REQ-EXS-KVK-001)
  - PHPUnit `ExampleSite*` and `ExampleSiteCommandsTest` (the installable list names `mijn-kvk`)
- [x] **T02**: Live: install, sign in as Fenna (live NC34 + PostgreSQL 16, 2026-12-03: done)
- [x] **T03a**: The resident menu opens with "Je bent ingelogd voor" and the organisation (`residentMenu.cardLabel`; the account's `organisationName` claim)
- [x] **T03**: PtOverview layout on the signed-in overview: the portal's part. Beside the greeting "Wijziging doorgeven" and "Uittreksel bestellen" (`greetingActions`); the card "Je organisatie" from the account's claims (`organisationCard`, REQ-EXS-KVK-002, portal 0.44.0, register 0.147.0). The cases, messages and counts under it are the case app's home page.
  - PHPUnit `PortalOrganisationCardTest`, `PortaliqRegisterConfigTest`; node `tests/organisation-card.spec.mjs`
