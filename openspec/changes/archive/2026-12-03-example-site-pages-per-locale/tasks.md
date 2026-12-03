# Tasks: example-site-pages-per-locale

- [x] **T01**: `ExampleSiteRows::keyOf` keys a page by route plus locale when the locale is not the portal's first; the installer passes the portal's first locale when it installs, proves and compares
  - PHPUnit `ExampleSiteRowsTest`, `ExampleSiteInstaller*`; `tests/example-site.spec.mjs` checks route uniqueness per locale
- [x] **T02**: `lib/Settings/sites/mijnoverheid-voorbeeld.json`: English pages and menus
- [x] **T03**: Live: install on Nextcloud 34 + PostgreSQL 16; the start page answers in Dutch, and in English for a reader who asks for English
  - Live 3 Dec 2026 (demo-portals; Nextcloud 34 on PostgreSQL 16, OpenRegister main b2f18b5f, portaliq development 760e2d04 plus this change): install creates 10 menus and 14 pages, a rerun keeps all, remove then install creates them again. `/` and `/contact` answer in Dutch, and with `?lang=en` in English, with the English menus in header and footer.
