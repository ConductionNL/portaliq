# Tasks: list-beside-open-record

- [x] OpenSpec change: proposal and spec delta on portal-contribution-contract (the besideRecord option)
- [x] Shell: keep the option on a `collection` blockLayout entry, drop it elsewhere
  - Files: lib/Service/Cms/PortalBlockLayoutTyped.php, src/site/lib/blockLayout.js
- [x] Site: draw the list in the side column while a record is open
  - Files: src/site/lib/blockLayout.js (pageParts, placeOf), src/site/pages/collections/ContributionPage.vue
- [x] Configure it on mijn-commonground's tickets page
  - Files: lib/Settings/sites/mijn-commonground.json
- [x] Tests for each scenario
  - Test: tests/block-layout.spec.mjs, PortalBlockLayoutTest::testACollectionEntryMayStayBesideAnOpenRecord
- [ ] Render check on the sandbox stack (signed in at 1440 and 390 px)
