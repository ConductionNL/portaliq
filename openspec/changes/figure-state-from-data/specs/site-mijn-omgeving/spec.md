# site-mijn-omgeving Delta: figure-state-from-data

## ADDED Requirements

### Requirement: A figure names its state from its own rows

A key figure MAY declare `stateTone`, one of neutral, success, info, attention or warning, for its own `state`, and `stateWhen`, an ordered list of at most ten rules. A rule names a `state` (per language in `states`), MAY name a `tone`, and MAY test the figure's number (`atLeast`, `atMost`: the count, the folded sum or mean, or the first row's field) and whether some row the figure counts has a field, dotted to read inside an object, with one of the `in` values. The server MUST drop a rule without a state, an unknown tone, a bound that is not a number and a `some` without a field or values. The site MUST show the state of the first rule whose tests all hold, a rule without a test always holding; without one it MUST show the figure's own `state` and `stateTone`; while the figure shows its empty value it MUST show no state. The state's mark MUST take the colour of its tone.

#### Scenario: The open tickets are within the agreement
- GIVEN the tickets figure counts open tickets and declares "Buiten afspraak" for some `agreement.state` breached, then "Binnen afspraak" from 1
- WHEN the client has two open tickets on track and one closed breached ticket
- THEN the figure reads 2 with the state "Binnen afspraak" and its info mark
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`

#### Scenario: The uptime falls below the agreement
- GIVEN the uptime figure declares "Alles werkt" from 99.5 and "Let op" without a test
- WHEN the mean uptime is 98.95
- THEN the state reads "Let op" with the attention mark
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`

#### Scenario: An empty figure vouches for nothing
- GIVEN a figure with state rules whose source could not be read
- WHEN the overview shows it
- THEN it shows its empty value and no state
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`
