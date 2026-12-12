# Tasks: detail-facts-order-and-join

- [x] **T1**: `PortalBlockLayoutFacts` keeps `fieldOrder` and `joinFacts` on a detail entry only; register schema 0.210.0 (portal 0.94.0) — PHPUnit `PortalBlockLayoutTest::testADetailEntryMayOrderAndJoinItsFacts`, `PortaliqRegisterConfigTest`
- [x] **T2**: `fieldOrderIn` / `joinFactsIn` (page language) and `joinedFacts` / `orderedFields` on the detail card — `tests/detail-fact-list.spec.mjs`
- [x] **T3**: MijnOverheid (voorbeeld) 'Uw verzoek': Periode on one line, Contact after Behandeld door, nl + en — `tests/detail-fact-list.spec.mjs`
- [ ] **T4**: live check against board rijkshuisstijl/PtCase (not run in this sandbox)
