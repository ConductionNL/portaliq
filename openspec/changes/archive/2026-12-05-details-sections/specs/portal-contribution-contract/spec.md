## ADDED Requirements

### Requirement: A contributed page may add its blocks to the details page

A contributed page MAY declare `detailsSection: true`. The page resolver MUST keep it only when it is `true` and the page is not `home`. The site MUST draw the blocks of every such page on the resident's details page ("Mijn gegevens"), after the registered details, in contribution order and without an app heading, and the page itself MUST stay reachable by its route; a page that also declares `menu: false` MUST NOT appear in the menu.

#### Scenario: Wilma's installations on Mijn gegevens
- GIVEN planninq's `clientAddress` page declares `detailsSection: true` and `menu: false` with her installations as rows and a link to "Mijn project"
- WHEN Wilma Brands opens Mijn gegevens in Mijn Zuidwaard
- THEN she reads "Je installaties" with her heat pump (In aanbouw, garantie 5 jaar) and her solar panels (In gebruik), as board zuidwaard/PtAccount's "Je adres en installaties"
- AND the menu has no item for that page
- @e2e exclude pinned by `tests/details-sections.spec.mjs` and `PageMenuKeysTest::testADetailsSectionIsKeptOnlyWhenTrueAndNeverBesideHome`; checked live on Nextcloud 34 + PostgreSQL 16

