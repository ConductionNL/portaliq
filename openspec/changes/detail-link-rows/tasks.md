# Tasks: detail-link-rows

- [x] 1.1 `linkRows.js`: `isLinkRowsFieldOf`, `kindRoutesIn`, `linkRowsOf` (at most five rows, title required, in-site routes only).
- [x] 1.2 DetailCard draws a `links` field as rows (a link per row with a route, else the title as text, the detail under it); blockLayout and ContributionPage pass `kindRoutes`.
- [x] 1.3 PHP: `CollectionFieldConfigNormaliser` keeps format `links`; `PortalBlockLayoutFacts` keeps a detail block's `kindRoutes`.
- [x] 1.4 mijn-conduction and mijn-commonground: `relations` last in Details, `environment` routed to `/mijn/stackiq/clientEnvironments`, `agreement` to `/mijn/pipelinq/contracts`.
- [x] 1.5 Tests: tests/link-rows.spec.mjs, ticket-details, PortalBlockLayoutTest, CollectionFieldConfigNormaliserTest.
- [ ] 2.1 Its own card "Hoort bij" under the timeline with a hexagon icon per kind, as the board draws it.
