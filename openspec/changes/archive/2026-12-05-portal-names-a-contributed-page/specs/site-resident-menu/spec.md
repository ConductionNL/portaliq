## ADDED Requirements

### Requirement: A portal may name a contributed page its own way

A portal's `residentMenu` MAY declare `labels`: per item name of a contributed page (`app:page`), a name per language code. The server MUST keep at most 40 such pages, each with only language codes and non-empty names, and MUST drop a name that is no `app:page` name. The site MUST read the name for the page language, else for that language's base (`en` for `en-GB`), as the page's label in the menu, its heading and its breadcrumb; a page or a language without one MUST keep the app's own label.

#### Scenario: Mijn Zuidwaard calls the invoices page Facturen
- GIVEN mijn-zuidwaard's `residentMenu.labels` names `shillinq:salesInvoices` `{nl: Facturen, en: Invoices}`, and shillinq calls the page "Mijn rekeningen"
- WHEN Wilma Brands opens her invoices
- THEN the menu item, the page heading and the breadcrumb read "Facturen" (English: "Invoices"), as on board zuidwaard/PtInvoices
- @e2e exclude pinned by `tests/portal-page-names.spec.mjs` and `PortalResidentMenuTest::testAPortalNamesAContributedPageItsOwnWay`; checked live on Nextcloud 34 + PostgreSQL 16

