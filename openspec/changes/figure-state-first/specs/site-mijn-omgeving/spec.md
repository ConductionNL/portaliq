# site-mijn-omgeving: delta for figure-state-first

## ADDED Requirements

### Requirement: A figures block may open each figure with its state

A figures overview block MAY set `stateFirst: true`. Each figure SHALL then show its state chip first, on its own line, followed by its value and its note. The figure's label SHALL stay in the markup before its value, so assistive technology reads it, and SHALL be hidden visually only. Without the option the block SHALL draw as before. Any value other than `true`, or the option on another block type, SHALL be left out when the overview is stored.

#### Scenario: The users figure reads as on the board

- GIVEN mijn-commonground's figures block sets `stateFirst` and the Gebruikers figure reads 412 users
- WHEN the overview shows it
- THEN the card opens with the chip "412 actief", then "412", then its note
- AND the label "Gebruikers" is not visible but is read first by a screen reader

#### Scenario: A block without the option keeps the label beside the chip

- GIVEN a figures block without `stateFirst`
- WHEN the overview shows it
- THEN each figure shows its label with the chip beside it, as before

#### Scenario: The option is kept only as true on a figures block

- GIVEN a figures block that sets `stateFirst` to "yes", and a greeting block that sets it to true
- WHEN the portal's overview is stored
- THEN neither block keeps the option
