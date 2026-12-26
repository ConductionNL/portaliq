## ADDED Requirements

### Requirement: A figure's state may follow its value

A key figure MAY declare `stateRules`, an ordered list of at most four rules,
each with a `state` (per language in `states`), an optional inclusive lower
bound `from`, an optional exclusive upper bound `below` and an optional `tone`
of `ok`, `info`, `warn` or `bad`. While the figure has a real value the portal
SHALL show as its state the first rule whose bounds hold the figure's number,
with `{value}` replaced by the shown value and the chip coloured by the rule's
tone. Without a matching rule the portal SHALL show the figure's fixed `state`.
An empty figure SHALL show no state. A rule without a state SHALL be ignored.

#### Scenario: Storage nearly full

- **GIVEN** a figure with rules `from 90: Bijna vol (warn)` and `below 90: Ruim genoeg (ok)`
- **WHEN** its value is 92%
- **THEN** its chip reads "Bijna vol" in the warning tone

#### Scenario: The count in the state

- **GIVEN** a users figure with the rule `from 1: {value} actief (ok)`
- **WHEN** it counts 412 users
- **THEN** its chip reads "412 actief"

#### Scenario: No value, no state

- **GIVEN** the same storage figure
- **WHEN** its source holds no number
- **THEN** it shows its calm empty value and no chip
