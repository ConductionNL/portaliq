# Tasks

- [x] Design: one same-origin site search route that combines the portal's content search (`/api/content/search`: pages, news, products where they are portal content) with the publication and subject reads (`/portal/api/site/publications`, `/portal/api/site/subjects`), or a client block that calls them side by side. Write the choice in design.md.
- [x] A site search block (widget) that lists mixed results with their kind and a kind filter, in the NL Design System look of the other result lists.
- [x] Make `headerSearch.route` lead to the site search page.
- [x] `lib/Settings/sites/zuiddrecht.json`: a site search page on `/zoeken`, the Woo search moved to its own route, the menus and the "Woo-publicaties" quick link pointed there, and a redirect from the old Woo search address with a query to the new one.
- [x] Tests and an e2e scenario.
- [x] The plain page draws the site search (`PlainSiteSearch`, `PlainSiteSearchReader`, `PlainSiteSearchResults`, registered in `PlainReadWidgets`), with PHPUnit tests.
