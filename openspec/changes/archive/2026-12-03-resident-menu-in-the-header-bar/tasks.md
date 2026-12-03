# Tasks: resident-menu-in-the-header-bar

- [x] **T01**: Register: `portal.residentMenu.inHeader` (boolean, default false); register 0.152.0, portal 0.48.0
  - PHPUnit `PortaliqRegisterConfigTest`, node `tests/example-site.spec.mjs`
- [x] **T02**: `PortalResidentMenu::project` passes `inHeader` only when it is `true`
  - PHPUnit `PortalResidentMenuTest::testTheMenuInTheHeaderBarIsProjectedOnlyWhenTrue`
- [x] **T03**: Site: `residentBarMenu()` turns the groups into one bar menu; the shell uses it for the header menus and leaves the side column out while it does
  - node `tests/resident-menu-in-header.spec.mjs`
- [x] **T04**: `mijnoverheid-voorbeeld` sets `residentMenu.inHeader: true`
- [x] **T05**: Live on Nextcloud 34 + PostgreSQL 16: Esther van Dam signed in on MijnOverheid (voorbeeld) sees the resident menu in the bar with the Berichtenbox count, and no side column on `/mijn`; signed out the bar is absent as before
