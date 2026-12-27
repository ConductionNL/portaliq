# site-mijn-omgeving: delta for figure-empty-label

## ADDED Requirements

### Requirement: An empty figure keeps its label visible

In a figures block with `stateFirst: true`, a figure SHALL hide its label visually only when it shows a state chip. A figure without a state chip, such as a figure that shows its empty value, SHALL show its label visibly before its value, so the card says which figure it is.

#### Scenario: An empty figure shows its label in a stateFirst block
@e2e exclude covered by tests/figure-state-first.spec.mjs 'an empty figure is not marked stated, so its label stays visible' (node)
- GIVEN mijn-commonground's figures block sets `stateFirst`
- AND the Gebruikers figure's source cannot be read
- WHEN the overview shows it
- THEN the card shows the label "Gebruikers" above "Nog niet bekend"

#### Scenario: A figure with a state still opens with its chip
@e2e exclude covered by tests/figure-state-first.spec.mjs 'a figure with a state chip is marked stated, so only its label hides' (node)
- GIVEN mijn-commonground's figures block sets `stateFirst`
- AND the Gebruikers figure reads 412 users
- WHEN the overview shows it
- THEN the card opens with the chip "412 actief"
- AND the label "Gebruikers" is hidden visually but read by a screen reader
