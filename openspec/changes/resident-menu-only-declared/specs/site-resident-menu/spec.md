## ADDED Requirements

### Requirement: A portal may make its declared groups the whole resident menu
A portal's `residentMenu` MAY set `onlyDeclared: true`. The resident menu SHALL then hold only the groups
the portal declares, and a contributed page those groups do not place SHALL be left out of the menu. Without
the key, or with any other value, the pages the groups do not place SHALL follow them as before.

#### Scenario: an app the layout does not place gets no tab
- **GIVEN** mijn-conduction with `residentMenu.onlyDeclared: true` and an app that contributes a page its groups do not name
- **WHEN** a signed-in client opens the own area
- **THEN** no menu group reads the app's own name

#### Scenario: other portals keep the rest of the pages
- **GIVEN** a portal without `onlyDeclared`
- **WHEN** an app contributes a page its groups do not name
- **THEN** that page follows the declared groups in a group of its own
