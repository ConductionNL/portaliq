## ADDED Requirements

### Requirement: A tile may say what it does under its label
A `cta` block MAY carry `text`. A tile under a heading with `text` MUST show its label over that line; a tile without it MUST look as before.

#### Scenario: A tile with a line
- GIVEN a `cta` block with label "Uittreksel bestellen" and text "Een digitaal gewaarmerkt uittreksel van je eigen onderneming."
- WHEN the overview renders the tiles under "Wat wil je regelen"
- THEN the tile shows the label and under it the line

#### Scenario: A tile without a line
- GIVEN a `cta` block without `text`
- THEN the tile shows only its label, as before
