# Tasks: greeting-line-in-the-page-language

- [x] **T01**: Register: portal `greetingLines`, `residentMenu.cardLabels` (portal 0.45.0, register 0.148.0)
  - PHPUnit `PortaliqRegisterConfigTest`; node `tests/example-site.spec.mjs`
- [x] **T02**: `PortalShell` projects `greetingLines`, `PortalResidentMenu` projects `cardLabels`
  - PHPUnit `PortalShellTest`, `PortalResidentMenuTest::testTheCardLabelMayNameItselfPerLanguage`
- [x] **T03**: `portalTextIn()`; the overview's greeting line and the menu card read the page language
  - node `tests/site-school-displays.spec.mjs`
- [x] **T04**: `mijn-kvk` names both in English
- [x] **T05**: Live (NC34 + PostgreSQL 16, 2026-12-03): Fenna on Mijn KVK in English reads "You are logged in for Bakkerij De Gouden Korst, KVK number …" and the card "You are logged in for"; Dutch unchanged
