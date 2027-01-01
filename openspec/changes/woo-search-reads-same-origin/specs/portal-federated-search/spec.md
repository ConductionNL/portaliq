## ADDED Requirements

### Requirement: The Woo search reads publications from the site's own origin
The public site SHALL list, filter and open publications through portaliq routes on the site's own origin, so a portal on its own domain loads them without a redirect and without a widened Content-Security-Policy. Only public reads SHALL pass: the allowed search, order, facet, filter and paging keys, and the GET verb.

#### Scenario: The Woo search lists publications on the portal's own host
- **GIVEN** the public site served on its own domain and the workplace on another host
- **WHEN** a visitor opens the Woo search page
- **THEN** the publications are listed with their facets and the browser makes no request to another host
- @e2e covered by tests/Unit/Service/Cms/SiteCatalogueReadTest.php 'testOnlyTheListedQueryKeysPass' (phpunit)

#### Scenario: Searching and filtering stay on the same origin
- **GIVEN** the Woo search page
- **WHEN** the visitor types a term, picks a facet value or pages on
- **THEN** every request goes to a portaliq route on the same origin and carries the term, the filter and the page
- @e2e covered by tests/Unit/Service/Cms/SiteCatalogueReadTest.php 'testOnlyTheListedQueryKeysPass' (phpunit)

#### Scenario: A publication opens on the same origin
- **GIVEN** a result in the list
- **WHEN** the visitor opens it
- **THEN** the publication page reads the publication through `/portal/api/site/publications/{id}`, and a withdrawn publication answers 410 with its notice
- @e2e covered by tests/Unit/Service/Cms/SiteCatalogueReadTest.php 'testAWithdrawnPublicationKeepsItsNotice' (phpunit)

#### Scenario: Only public reads pass
- **GIVEN** the same-origin publications route
- **WHEN** it is called with a key outside the allowed keys, with a path in the id, or with any verb but GET
- **THEN** that key is not passed on, the read is refused, and a non-GET request is not routed
- @e2e covered by tests/Unit/Service/Cms/SiteCatalogueReadTest.php 'testOnePublicationIsReadByPlainIdOnly' (phpunit)
