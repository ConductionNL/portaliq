## ADDED Requirements

### Requirement: The apps block may draw as a grid of tiles
The apps widget SHALL accept `display: "grid"`, which draws the block's heading and link like the card and
each installed app as a tile with its mark over its name, in as many columns as the set names (four when it
names none), with the lede line under the tiles. The card and the plain list SHALL stay as they are.

#### Scenario: Mijn commonground.nu shows its apps as tiles
- GIVEN mijn-commonground's Apps widget with `display: "grid"` and the link "Beheren"
- WHEN Sanne opens the overview at `/mijn` signed in with eight apps on her environment
- THEN "Apps" shows eight tiles in two rows of four, each a mark over the app's name, and "Beheren" beside the heading

#### Scenario: Without grid the block is unchanged
- GIVEN an apps widget with `display: "card"` or no display
- WHEN a resident opens the overview
- THEN the apps show as the card's rows or the plain list, as before
