## Tasks
- [x] Widen `SiteCatalogueRead` to pass the search, order, facet and filter keys, with tests
- [x] Add the same-origin read for one publication (`/portal/api/site/publications/{id}`), with tests
- [ ] Add the same-origin read for a publication's attachments if `/publicatie` needs one
- [ ] Point `FederatedSearchBlock`, `PublicationDetailBlock`, `searchSuggestions.js` and `documentRoute.js` at the same-origin routes by default
- [ ] Replace the explicit opencatalogi endpoint in `lib/Settings/sites/zuiddrecht.json` and `lib/Repair/InitializeDemoPortal.php`
- [ ] Node tests for the endpoint constants
