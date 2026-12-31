## Tasks
- [x] Widen `SiteCatalogueRead` to pass the search, order, facet and filter keys, with tests
- [x] Add the same-origin read for one publication (`/portal/api/site/publications/{id}`), with tests
- [x] Add the same-origin read for a publication's attachments (`/portal/api/site/publications/{id}/attachments`)
- [x] Point `FederatedSearchBlock`, `PublicationDetailBlock`, `searchSuggestions.js` and `documentRoute.js` at the same-origin routes by default
- [x] Replace the explicit opencatalogi endpoint in `lib/Settings/sites/zuiddrecht.json` and `lib/Repair/InitializeDemoPortal.php`
- [x] Node tests for the endpoint constants
