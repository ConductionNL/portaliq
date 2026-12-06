## ADDED Requirements

### Requirement: A cases block may draw its cases as tiles
A cases block MAY declare `display: "tile"`. Each case then draws as a square card: the tag and the case number on top, the title as the card's one link, the case type, the step position with the status beside it unless the tag reads it, one segment per step and a note. Tiles stand in columns of at least 300px that keep their width when there are fewer cases than columns.

#### Scenario: Fenna's branch office case
- GIVEN mijn-kvk's block "Waar staan je zaken" with `display` "tile"
- AND Fenna's case HR-2026-0431 at step 2 of 4, waiting for her
- WHEN Fenna opens /mijn
- THEN a card shows "Wacht op jou" left and "HR-2026-0431" right above "Nevenvestiging Marktplein 4, Amersfoort"
- AND under "Stap 2 van 4" four segments: one done, one in the turn colour, two to do

#### Scenario: A closed case
- GIVEN a closed case with five steps
- WHEN it draws as a tile
- THEN all five segments are done and the note says how it ended

#### Scenario: An unknown display
- GIVEN a cases block with `display` "cards"
- WHEN the portal is projected
- THEN the block keeps no display and draws the folder card
