# Design

- **Decision: same-origin proxy, not a wider CSP.** The story prefers it, and widening `connect-src` to the workplace host would let the public page call any route there.
- **Routes.** `GET /portal/api/site/subjects` (featured filter and count pass through) and `GET /portal/api/site/publication-counts` (the facet request the counts use). Both are public, `@NoCSRFRequired`, and answer only the fields `subjects.js` reads.
- **Server side.** A small service reads opencatalogi's published themes and federated publications through OpenRegister, the way `PlainPublicationSearch` already does for the search page, so no HTTP call to the workplace host is made.
- **Failure.** opencatalogi absent gives the `absent` state and a failed read the `failed` state, as `fetchFeatured` and the counts reader report them today.
