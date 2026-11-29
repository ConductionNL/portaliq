# Tasks: portal-public-catalogue

- [x] **T1**: `PublicIndexItems` (the item shape), `getPublicIndex` reserved in `TimelineProviderMethod`
  - PHPUnit `PublicCatalogueTest::testAnAppAnswerIsHeldToItsShape`
- [x] **T2**: `PublicCatalogue` (news + each app, cached per portal), `PublicCatalogueQuery` (words, types, facets with counts, upcoming, sort, pages), `PublicNewsReader::allFor`
  - PHPUnit `PublicCatalogueTest` (gathering, cache, query, upcoming, sort, pages)
- [x] **T3**: `GET /api/content/catalogue`, gated by the portal's sign-in modes
  - PHPUnit `PublicCatalogueTest::testTheEndpointAnswersAVisitorOfAPublicPortalAndRefusesOneThatIsNot`
- [x] **T4**: `nlCatalogue` widget (on demand), registry, meta, `SITE_COMPOSITIONS`; `nlEventList` `source`; `WidgetGrid` hands both the portal
  - node `tests/portal-public-catalogue.spec.mjs` (`check:portal-public-catalogue`, in `check:specs`); `widget-registry`, `widget-tokens` green
- [x] **T5**: live check next to the Vaartveld, Esdoornveen and Warmtepompacademie `Zoeken` boards, after learniq declares its index (`portal-public-index`) and the example portals place the block
  - Live 29 Nov 2026, twice, with learniq#2867 (sandbox NC 34.0.6 + PostgreSQL 16, OpenRegister main, portaliq and learniq development; po, vo, mbo and training sets). `GET /api/content/catalogue` answers every example portal (Vaartveld 16 items, Esdoornveen 8, the Warmtepompacademie 5, De Wilgenboom 12) with facets and counts; a header search lands on each Zoeken page with words, filters, sort and results. Red fixed here: the gathered items were cached per portal only, so the language of the first visitor (English facets and kinds) was served to every visitor; `CatalogueCache` now keeps one entry per portal and language, injected in place of the bare cache (PHPUnit `PublicCatalogueTest::testTheCacheKeepsOneEntryPerLanguage`). Esdoornveen's header search pointed at a news list; learniq#2867 points it at its programme catalogue. Change archived, specs synced.
- [x] **T6**: `openspec validate portal-public-catalogue --strict`
