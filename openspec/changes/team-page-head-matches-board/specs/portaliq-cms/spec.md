## MODIFIED Requirements

### Requirement: The team page head matches board PtTeam

The Mijn Conduction team page SHALL be headed "Team" with the eyebrow "Team · {organisationName}" in Dutch and English, and its lead SHALL say who sees the page and where a person's own details are.

#### Scenario: Head matches the board
- **GIVEN** board conduction/PtTeam
- **WHEN** the signed-in team page is opened in Dutch or in English
- **THEN** its heading is "Team", its eyebrow is "Team · <organisation>" and its lead names the administrator-only page and Account
