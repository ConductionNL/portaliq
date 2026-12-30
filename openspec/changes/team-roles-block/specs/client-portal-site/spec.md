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

### Requirement: The team page rail jumps to every card of board PtTeam

The settings rail of the team page MUST list, in this order, People, Roles, Organisation and Sign in through your organisation (Mensen, Rollen, Organisatie, Inloggen via je organisatie), each jumping to its card on the page. Roles MUST jump to the heading of the Roles section inside the own-team block.

#### Scenario: The rail of the team page
- GIVEN the Mijn Conduction team page in Dutch or English
- WHEN its settings rail renders
- THEN it shows four links in the board's order, and each one points at a card or section that is on the page
- @e2e exclude covered by tests/own-account.spec.mjs (node) and the signed-in render of 30 Dec 2026 on the story
