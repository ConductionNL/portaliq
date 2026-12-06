## ADDED Requirements

### Requirement: A sign-in card's line is its own row beside blocks
On a sign-in page that carries blocks, a card without a mark SHALL render its line after the card's head, as the card's own row. Elsewhere the line SHALL stay inside the title's block.

#### Scenario: Mijn KVK's account card
- GIVEN mijn-kvk's sign-in page with blocks and the card "Met je KVK-account" without a mark
- WHEN a visitor opens /mijn
- THEN the line "Voor ondernemers die van KVK een account kregen bij hun inschrijving." is a sibling after the card's head
- AND it stands 14px under the title, as before

#### Scenario: A page without blocks
- GIVEN a sign-in page without blocks
- WHEN a visitor opens it
- THEN each card's line stays inside the title's block, as before
