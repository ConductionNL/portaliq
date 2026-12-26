## ADDED Requirements

### Requirement: The team page lists the roles with their counts

The own-team block MUST show, below the team table, a Roles section with one line per role the portal knows (administrator and member), each with what the role may and the number of people in the team who hold it. The counts MUST be read from the team, and a role nobody holds MUST show 0. The section MUST be left out while the team is empty.

#### Scenario: An administrator opens the team page
- GIVEN a team of one administrator and three members
- WHEN the administrator opens the team page
- THEN the Roles section shows Administrator with 1 and Member with 3, each with what it may
- @e2e exclude covered by tests/mijn-widgets.spec.mjs (node) until the signed-in render

#### Scenario: No people are listed
- GIVEN the reader answers no people
- WHEN the team block renders
- THEN no Roles section is shown
- @e2e exclude covered by tests/mijn-widgets.spec.mjs (node)
