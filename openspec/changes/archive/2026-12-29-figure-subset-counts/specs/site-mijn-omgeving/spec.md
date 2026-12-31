## ADDED Requirements

### Requirement: A figure's note may name counts of its own rows

A figure MAY declare `counts`, at most three entries of `field`, `values` (at most ten) and `as`. Each counts the rows of the figure's source whose `field` holds one of `values`, over all rows of the source. A count without a field, a name or a value MUST be left out. A figure MAY declare `noteCounted` (per language in `noteCounteds`), which names counts as `{as}`. While the figure has a value and every count it names is above zero, the figure MUST show `noteCounted` with the counts filled in. Otherwise it MUST show its plain `note`. A note filled from the row behind the value (`noteFrom`) still wins over both.

#### Scenario: Tickets that wait on the client
- **GIVEN** mijn-commonground's Tickets figure counts open tickets and declares `counts` of status `awaiting_customer` as `waitingCount`, with `noteCounted` "open tickets, {waitingCount} wacht op jou"
- **WHEN** a client with four open tickets, one of them awaiting the client, opens the start page
- **THEN** the figure reads "4" with the note "open tickets, 1 wacht op jou", and in English "open tickets, 1 waiting on you"

#### Scenario: Nothing waits on the client
- **GIVEN** the same figure
- **WHEN** no open ticket has status `awaiting_customer`
- **THEN** the figure shows its plain note "open tickets"

#### Scenario: A count that is not whole
- **GIVEN** a figure whose `counts` holds an entry without values
- **WHEN** the portal is read
- **THEN** that entry is left out, and a `noteCounted` that names it shows the plain note
