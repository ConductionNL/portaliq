# Tasks: example-site-mijn-zuidwaard

- [x] **T01**: `lib/Settings/sites/mijn-zuidwaard.json`: portal, menus, start page and the linked pages (REQ-EXS-MZ-001)
  - PHPUnit `MijnZuidwaardSiteTest` (every link lands on a page) and `ExampleSiteCommandsTest` (the installable list names `mijn-zuidwaard`)
- [x] **T02**: `lib/Settings/example-sets/zuidwaard.json`: Wilma Brands' portal account, card and way in (REQ-EXS-MZ-002)
- [x] **T03**: Live: install on Nextcloud 34 + PostgreSQL 16, render `/` in the zuidwaard set, Wilma signs in with one click (1 portal, 3 menus, 17 pages; set install, rerun writes nothing, remove + install clean)
