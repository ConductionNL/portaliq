# Tasks: overview-column-heading

- [x] 1.1 `PortalOverview` keeps a collection block's columns through `PortalBlockLayoutColumns`, so an own column survives (lib/Service/Cms/PortalOverview.php).
- [x] 1.2 `columnsPicked` reads an own column's heading in the page language; ContributionPage passes it (src/site/lib/blockLayout.js).
- [x] 1.3 mijn-conduction's "Open tickets" heads its first column "Ticket" (lib/Settings/sites/mijn-conduction.json).
- [x] 1.4 PHPUnit `testACollectionBlockHeadsAColumnItself` and the node spec in tests/table-own-columns.spec.mjs.
- [x] 1.5 The register schema lets an overview collection block's `columns` hold `{field, label, labels}`: register 0.261.0, portal 0.144.0 (lib/Settings/portaliq_register.json). Without it OpenRegister refused the site install.
