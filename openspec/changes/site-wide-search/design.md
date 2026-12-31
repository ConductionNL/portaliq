# Design: site-wide search

## Decision: combine on the client, not in a new server route

The story offered two ways: one same-origin route that combines the content search with the subject and publication reads, or a block that calls them side by side. We take the block.

- Each read already applies its own visibility: the content search delegates to OpenRegister with RBAC and the published predicate (portal-public-search), and the subject and publication reads go through `SiteCatalogueRead` with the portal's catalogue scope. A combining route would have to repeat or proxy those decisions; a block that only calls them cannot widen what a visitor sees.
- The three reads already have their own rate limits and caching. A combining route would triple the backend work per request behind one limit.
- A read that fails costs only its own rows. The block says which part of the site could not be searched, and the rest stays.

The cost is three requests per search instead of one. They run in parallel and are small (20 rows each).

## Kinds

The content search knows `page`, `news` and `document`. Products on the zuiddrecht site are content pages, so the placement names its product routes (`productRoutes`) and a page under one of them is listed as a product. Subjects and Woo publications come from their own reads. The kind words ("Pagina", "Nieuws", "Onderwerp", "Product", "Woo-publicatie") are props with Dutch defaults, as on the other result lists.

## The old Woo search address

`/zoeken` becomes the site search. A bare `/zoeken?_search=afval` is a site search, which is what the header sends. An old Woo search link carries facet filters (for example `category`); such an address moves to the Woo search page with the same query (`movedWooSearch`).

## Files

- `src/site/lib/siteWideSearch.js`: request building, merging, kind counts and filter (framework-free, node tests in `tests/site-wide-search.spec.mjs`).
- `src/site/components/SiteSearchBlock.vue`: the block.
- `lib/Settings/sites/zuiddrecht.json`: the site search page, the Woo search on `/woo-publicaties`, and the links pointed there.

## The publication page's link back

The site search opens a Woo publication on `/publicatie/<id>?_search=<term>`. The publication block, given `searchLink` (the Woo search route), shows "Zoek in alle Woo-publicaties" leading to that search with the same term. Without a term in the address it shows no link.

## Not in this change

The no-JavaScript page renderer (`lib/Service/Cms/Plain*`) draws the publication widgets only; the site search block has no plain rendering yet. That is a follow-up story.
