## ADDED Requirements

### Requirement: A link list may draw as a card on the primary colour

`nlLinkList` MUST accept `display: inverse`: a rounded card on the primary colour (the inverse
sign-in card's colours) whose heading, intro, links and link descriptions are in the light text
colour, the links drawn as outlined buttons side by side that wrap on a narrow screen. Every other `display` value MUST render as before, and an unknown value MUST stay `plain`.

#### Scenario: "Storing buiten kantoortijd?"
@e2e exclude held in tests/site-board-columns.spec.mjs; live screenshot by demo-portals
- GIVEN the Mijn Zuidwaard start page with "Storing buiten kantoortijd?" as `display: inverse`, an intro and two links
- WHEN the page renders
- THEN the heading, the intro and both links read light on the primary colour, the links as outlined buttons on one line as board zuidwaard/PtStart draws "Bel 0800 000 0000" and "Storing melden"

### Requirement: A card with one link and no heading is a tile

An `nlLinkList` with `display: card`, no heading and exactly one link MUST draw as a tile: the whole card
is the link, the label is the tile's title in the primary colour with a chevron in the accent colour at
its end, and the link's description stands under it. A card with a heading or with more links MUST
render as before.

#### Scenario: "Storing melden" on the Mijn Zuidwaard start page
@e2e exclude held in tests/site-board-columns.spec.mjs; live beside board zuidwaard/PtStart in tasks.md T03
- GIVEN the Mijn Zuidwaard start page, whose six cards under "Wil je iets regelen zonder in te loggen?" each hold one link with a description
- WHEN the page renders
- THEN each card reads its title with an orange chevron and its description under it, and a click anywhere on the card opens the page

#### Scenario: A card of links keeps its look
@e2e exclude held in tests/site-board-columns.spec.mjs
- GIVEN a card with the heading "Regelen" and one link, or a card with two links
- WHEN it renders
- THEN it is a card of links as before, with no chevron
