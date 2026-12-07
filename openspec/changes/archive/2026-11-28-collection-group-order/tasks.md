# Tasks: collection-group-order

- [x] **T1**: `groupRows()` takes an order; `groupOrderOf()` reads `groupOrder: 'rows'`; the site page passes the collection's order
  - Files: src/shared/collectionGroups.js, src/site/pages/collections/ContributionPage.vue
  - Test: `node --test tests/collection-groups.spec.mjs` ("groupOrder 'rows': the group of the first row comes first", "without groupOrder the groups read in the order of their headings", "groupOrder 'rows' still puts rows without a value last", "the site page passes the collection group order to groupRows")
- [x] **T2**: the normaliser keeps `groupOrder` only as 'rows' or 'heading' beside a kept `groupByField`
  - Files: lib/Contribution/CollectionGroupOrderKey.php, lib/Contribution/CollectionConfigNormaliser.php
  - Test: PHPUnit `PortalManifestNormaliserTest::testAGroupOrderIsKeptOnlyAsRowsOrHeadingBesideAGroupField`, `CollectionGroupOrderKeyTest`
- [x] **T3**: Live: an employer on the warmtepompacademie portal sees F-gassen (2027) above BRL 6000-21 (2028) under "Certificaten" (learniq live lane, once learniq declares `groupOrder: 'rows'`).
  - Run live 28 Nov 2026 on a sandbox Nextcloud 34 (PostgreSQL 16) with OpenRegister main, thematiq, portaliq and learniq development (learniq declares `groupOrder: 'rows'` in `lib/Portal/EmployerSitePages.php`), the training example set loaded with `occ learniq:example-set:load training`: learniq `tests/e2e/portal-design/warmtepompacademie.spec.ts` "Certificaten: her people's certificates, the first to expire first" 2/2 (desktop 1440 and phone 390). Linda Jansen signs in on the warmtepompacademie portal, opens Certificaten and sees the F-gassen categorie 1 group (Tom Verbeek) above BRL 6000-21, bovengronds deel (Sanne Kok); no serious axe finding, no horizontal scroll on the phone.
