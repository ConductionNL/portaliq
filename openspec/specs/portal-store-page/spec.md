# portal-store-page Specification

## Purpose
An admin installs a published portal configuration (a theme, a set of pages, or a form's flows) from a marketplace page inside portaliq. The page is the shared nextcloud-vue marketplace page declared in the manifest; the store backend is OpenRegister's generic store controller, which portaliq reaches through two aliased routes and does not reimplement.

## Requirements

### Requirement: The store page lists and installs published portal configurations

portaliq SHALL declare a manifest page of type `store` that renders the shared marketplace page, and SHALL register the routes `GET /api/store/items` (search) and `POST /api/store/items/{slug}/install` (install), both aliased to OpenRegister's generic store controller. portaliq SHALL NOT ship a store controller of its own.

#### Scenario: The store page shows the published items
- **GIVEN** an admin is signed in to portaliq
- **WHEN** the admin opens the marketplace page
- **THEN** the page SHALL request `/apps/portaliq/api/store/items`
- **AND** the page SHALL list the published themes, page sets and form flows the store returns
- @e2e exclude the list is the shared nextcloud-vue marketplace page and runs against OpenRegister's store plane, which this repository cannot start in CI; portaliq's half (the declared `store` page, the admin-only menu entry, no own controller) is covered by tests/store-page-manifest.spec.mjs and the routes by StoreRouteWiringTest. The request and the click are not asserted here (node, phpunit)

#### Scenario: An admin installs an item
- **GIVEN** the marketplace page lists a published page set
- **WHEN** the admin chooses install on that item
- **THEN** the page SHALL post to `/apps/portaliq/api/store/items/{slug}/install`
- **AND** the installed configuration SHALL be available in the portal afterwards
- @e2e exclude the install is the shared nextcloud-vue marketplace page and runs against OpenRegister's store plane, which this repository cannot start in CI; portaliq's half (the declared `store` page, the admin-only menu entry, no own controller) is covered by tests/store-page-manifest.spec.mjs and the routes by StoreRouteWiringTest. The request and the click are not asserted here (node, phpunit)

#### Scenario: The store routes answer instead of the page fallback
- **GIVEN** portaliq is installed
- **WHEN** a client requests `GET /apps/portaliq/api/store/items`
- **THEN** the answer SHALL come from the store controller as JSON
- **AND** it SHALL NOT be the single-page app's HTML fallback
- @e2e exclude covered by StoreRouteWiringTest::testStoreRoutesAreDeclaredWithTheEngineUrlVerbAndSlugBound and StoreRouteWiringTest::testStoreRoutesAreDeclaredAheadOfTheSpaCatchAll (phpunit)
