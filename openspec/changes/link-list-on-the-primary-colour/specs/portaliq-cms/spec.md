## ADDED Requirements

### Requirement: A link list may draw as a card on the primary colour

`nlLinkList` MUST accept `display: inverse`: a rounded card on the primary colour (the inverse
sign-in card's colours) whose heading, intro, links and link descriptions are in the light text
colour. Every other `display` value MUST render as before, and an unknown value MUST stay `plain`.

#### Scenario: "Storing buiten kantoortijd?"
@e2e exclude held in tests/site-board-columns.spec.mjs; live screenshot by demo-portals
- GIVEN the Mijn Zuidwaard start page with "Storing buiten kantoortijd?" as `display: inverse`, an intro and two links
- WHEN the page renders
- THEN the heading, the intro and both links read light on the primary colour
