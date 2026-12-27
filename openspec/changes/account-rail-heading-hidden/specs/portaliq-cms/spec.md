## ADDED Requirements

### Requirement: A link list's heading may be for screen readers only

A link list MAY set `headingHidden`. Its heading MUST then stay in the page and keep naming the list's navigation landmark, and MUST NOT be drawn. Without it the heading is drawn as before. The account and team side menus of mijn-conduction MUST set it in Dutch and in English, as boards conduction/PtAccount and PtTeam draw them.

#### Scenario: The account page's side menu
- GIVEN the signed-in account page of mijn-conduction
- WHEN it is opened in Dutch or in English
- THEN the side menu shows its links without the heading "Instellingen" or "Settings"
- AND a screen reader still announces the menu by that name
- @e2e exclude covered by tests/link-list-side-menu.spec.mjs (node) until the signed-in render

#### Scenario: Another link list
- GIVEN a link list without `headingHidden`
- WHEN its page is opened
- THEN its heading is drawn above the links
- @e2e exclude covered by tests/link-list-side-menu.spec.mjs (node)
