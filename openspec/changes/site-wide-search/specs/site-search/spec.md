## ADDED Requirements

### Requirement: The header search must search the whole site

The header's search box SHALL lead to a site search page that lists, for one term, the matches of every kind the portal can show: pages, news items, subjects, products and Woo publications. Each result SHALL carry its kind, its title, a short text and a link to where it lives on the site. The page SHALL read the portal's own public reads (the content search, the subject read and the publication read) and SHALL NOT add a read of its own, so it lists only what those reads show the visitor.

#### Scenario: The header search searches the whole site
- **GIVEN** the zuiddrecht site with pages, news items, subjects, products and Woo publications
- **WHEN** a visitor types "afval" in the header search box and presses Enter
- **THEN** the site search page (`/zoeken`) shows the matches of every kind, each with its kind ("Pagina", "Nieuws", "Onderwerp", "Product", "Woo-publicatie"), its title, a short text and a link to where it lives on the site
- @e2e `tests/e2e/site-wide-search.spec.ts`

#### Scenario: Only what the visitor may read
- **GIVEN** an anonymous visitor
- **WHEN** they search
- **THEN** no result is listed that the public content and publication reads would not show them, and no result links off the site
- @e2e exclude unit-tested: `tests/site-wide-search.spec.mjs` (the block adds no read of its own; visibility is the reads' own, covered under portal-public-search "Search MUST NOT return what the caller may not read")

#### Scenario: No results says so
- **GIVEN** a term nothing matches
- **WHEN** the visitor searches
- **THEN** the page says that nothing was found and offers the contact page, in "u" form
- @e2e `tests/e2e/site-wide-search.spec.ts`

### Requirement: Results can be narrowed by kind

The site search page SHALL offer a filter with one choice per kind that has results, plus all. Picking a kind SHALL list only that kind's results, and the count per kind SHALL stay visible.

#### Scenario: Results can be narrowed by kind
- **GIVEN** the site search page with results of several kinds
- **WHEN** the visitor picks one kind
- **THEN** only results of that kind are listed, with the count per kind kept visible
- @e2e exclude unit-tested: `tests/site-wide-search.spec.mjs`

### Requirement: The Woo search is its own page

The Woo search SHALL live on its own route, and every menu item and quick link named "Woo-publicaties" SHALL lead there. An old Woo search address that carries filters SHALL move to the Woo search page with the same query; a bare term on the old route is a site search.

#### Scenario: The Woo search is its own page
- **GIVEN** the main menu item and the quick link "Woo-publicaties"
- **WHEN** a visitor opens it
- **THEN** it goes to the Woo search page (`/woo-publicaties`) with the publication facets, not to the site search
- @e2e `tests/e2e/site-wide-search.spec.ts`

### Requirement: A Woo publication in the site search opens its publication page

A Woo publication in the site search results SHALL link to its publication page, and that page SHALL offer a link "Zoek in alle Woo-publicaties" to the Woo search with the same term.

#### Scenario: A Woo publication in the site search opens its publication page
- **GIVEN** a Woo publication among the site search results
- **WHEN** the visitor opens it
- **THEN** the publication page opens, and a link "Zoek in alle Woo-publicaties" leads to the Woo search with the same term
- @e2e exclude unit-tested: `tests/site-wide-search.spec.mjs`; the rig's publications come from a catalogue the e2e stack does not seed

### Requirement: The site search works without JavaScript

The plain page renderer SHALL draw the `nlSiteSearch` block as plain HTML: a GET search form, and for the submitted term the matches of the content search, the subjects read and the publications read, each with its kind, title, short text and link. It SHALL read the same public endpoints as the JavaScript block, anonymously, and SHALL add no visibility rule of its own. When every read fails it SHALL say so instead of reporting no results.

#### Scenario: The plain site search lists every kind
- **GIVEN** the `/zoeken` page with an `nlSiteSearch` block
- **WHEN** the plain renderer draws `/zoeken?_search=afval`
- **THEN** it lists the matches of the content search, the subjects read and the publications read, each with its kind, title, short text and link, as the JavaScript block does
- @e2e exclude unit-tested: `tests/Unit/Service/Cms/PlainSiteSearchTest.php`

#### Scenario: Only what the visitor may read
- **GIVEN** an anonymous visitor
- **WHEN** the plain renderer searches
- **THEN** it calls the same public reads without a cookie or Authorization header and adds no visibility rule of its own
- @e2e exclude unit-tested: `tests/Unit/Service/Cms/PlainSiteSearchReaderTest.php`
