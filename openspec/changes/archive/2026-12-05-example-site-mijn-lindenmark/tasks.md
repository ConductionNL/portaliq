# Tasks: example-site-mijn-lindenmark

- [x] **T01**: `lib/Settings/sites/mijn-lindenmark.json`: portal, footer menus, start page, service and information pages, nl and en (REQ-EXS-ML-001)
  - PHPUnit `MijnLindenmarkSiteTest`, `ExampleSiteCommandsTest`; node `example-site.spec.mjs`
- [x] **T02**: `nlLinkList` link `facts` (REQ-EXS-ML-002)
  - node `link-list-facts.spec.mjs`
- [x] **T03**: `hero` aside takes `nlSignIn`; `PortalTokenCss` takes the `thematiq` family (REQ-EXS-ML-003)
  - PHPUnit `PortalTokenCssTest`
- [x] **T04**: Live: install on Nextcloud 34 + PostgreSQL 16, render `/` in nl and en (1 portal, 6 menus, 32 pages; six fact lines; sign-in card beside the search; remove + install clean; no page errors)
- [x] **T05**: The signed-in overview after board frankendesk/PtOverview: `portal.greetingActions` (Nieuwe aanvraag) and `portal.blockLayout` (Vraagt uw actie, Mijn zaken, Nieuwe berichten; start tiles and recent changes hidden), nl and en (REQ-EXS-ML-001)
  - PHPUnit `MijnLindenmarkSiteTest::testTheOverviewFollowsTheBoard`; live as the frankendesk set's example resident on Nextcloud 34 + PostgreSQL 16
