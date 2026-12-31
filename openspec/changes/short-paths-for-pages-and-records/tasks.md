# Tasks: short-paths-for-pages-and-records

- [x] 1. Find why zuiddrecht.nl gets long addresses and decide in design.md how a trusted proxy declares the public host (D1).
- [ ] 2. Record paths: a detail page writes `/<page route>/<segment>` instead of `&record=<uuid>`; `publicRecordsApi.js` and the record reads resolve a segment by the configured property, falling back to the id.
- [x] 3. Redirect `?route=` and `&record=` addresses to the short path on a root host, server-side in `PortalPageController`.
- [x] 4. `lib/Settings/sites/zuiddrecht.json`: declare zuiddrecht.nl, www. and mijn. as domains served at the root, and name the slug property on the detail pages.
- [ ] 5. Canonical address and sitemap use the short paths.
- [ ] 6. Tests: PHPUnit for the record lookup by path and the redirect, node tests for `siteAddress.js`.
