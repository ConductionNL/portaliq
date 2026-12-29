## ADDED Requirements

### Requirement: The commonground sign-in page matches its board

The sign-in page of mijn-commonground SHALL use the dark blue ground rgb(20, 52, 98) for the page and the left panel, a 568 px wide left panel with a 24 px radius and a white 36 px heading, and a card with no border and a 24 px radius.

#### Scenario: commonground/PtSignIn
- **GIVEN** board commonground/PtSignIn
- **WHEN** the signed-out portal page is opened at 1440 px
- **THEN** the page and panel use #143462, the panel is 568 px wide with a 24 px radius and a 36 px white heading

#### Scenario: Phone width
- **GIVEN** the same page at 390 px wide
- **WHEN** it is opened
- **THEN** the panel stands full width and nothing overflows
