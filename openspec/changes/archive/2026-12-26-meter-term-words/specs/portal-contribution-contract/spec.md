## ADDED Requirements

### Requirement: A meter may name its agreed term

A meter value MAY carry `kind` and `duration`. On a card the portal SHALL name
the term over the bar when the kind is `resolution`, `firstResponse` or
`acknowledgement` and the duration is an ISO 8601 duration of one unit (days,
hours or minutes), in the reader language. Under a paused meter on a card the
portal SHALL say that the clock stands still while it waits on the reader. A
compact meter in a table cell SHALL draw neither.

#### Scenario: A ticket that waits on the customer

- **GIVEN** an agreement `{kind: resolution, duration: P2D, progress: 55, paused: true}`
- **WHEN** the ticket card draws it in Dutch
- **THEN** it reads "oplossing binnen 2 dagen" over the bar, "55%, gepauzeerd" under it and "De klok staat stil zolang het op jou wacht."
- @e2e exclude covered by tests/meter-render.spec.mjs 'a meter names its agreed term and what a pause means, in the reader language (board conduction/PtTicket)' (node)

#### Scenario: A term the portal cannot word

- **GIVEN** an agreement with duration `P1DT2H`
- **WHEN** the card draws it
- **THEN** no term words are drawn and the bar reads as before
- @e2e exclude covered by tests/meter-render.spec.mjs 'a meter names its agreed term and what a pause means, in the reader language (board conduction/PtTicket)' (node)
