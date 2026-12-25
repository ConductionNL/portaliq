## ADDED Requirements

### Requirement: The house mark takes its shape from the set

The site's house marks (the heading eyebrow, a figure's state mark, the greeting eyebrow, the link rows mark, and the own-account, own-team and maintenance marks) MUST take their shape from the portal token `--nldesign-website-house-mark-clip-path`. Without the token a mark MUST be a plain block. No site component MAY draw a fixed hexagon: the hexagon is Conduction's mark and only a Conduction portal sets it.

#### Scenario: A commonground ticket's 'Hoort bij'
- GIVEN mijn.commonground.nu, whose tokens set the house mark to its diamond
- WHEN a signed-in visitor opens a ticket
- THEN the marks before 'Hoort bij' rows are diamonds, not hexagons

#### Scenario: Conduction keeps its hexagon
- GIVEN mijn.conduction.nl, whose tokens set the house mark to the pointy-top hexagon
- WHEN a signed-in visitor opens a ticket or the start page
- THEN the marks read as hexagons, as before
