## ADDED Requirements

### Requirement: A portal may show its own area without a breadcrumb
A portal record MAY set `ownAreaBreadcrumb: false`. The site SHALL then draw no breadcrumb on any page
of the own area, signed in or on its sign-in step. Without the key, or with any other value, the site
SHALL draw the trail as before.

#### Scenario: Mijn KVK has no trail
- GIVEN the portal `mijn-kvk` with `ownAreaBreadcrumb: false`
- WHEN Fenna opens the overview at `/mijn` signed in
- THEN the page shows no breadcrumb and the greeting follows the header

#### Scenario: other portals keep their trail
- GIVEN a portal record without `ownAreaBreadcrumb`
- WHEN a resident opens `/mijn` signed in
- THEN the breadcrumb reads "Home > Mijn omgeving > Overzicht" as before
