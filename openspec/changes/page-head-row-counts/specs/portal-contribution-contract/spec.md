## ADDED Requirements

### Requirement: A page head may count the visitor's own rows per state

A page head row MAY carry up to three `counts` rules, each a `field`, a list of
`values` and a placeholder name `as`. The site SHALL fill `as` with the number of
the visitor's own rows of that collection whose `field` holds one of `values`,
and SHALL leave `as` unset when that number is nought, so a sentence naming it is
left out whole. A rule without a field, values or `as` SHALL be left out.

#### Scenario: Open and waiting tickets in the title
- **GIVEN** mijn-commonground titles its tickets page `{openCount} open, {waitingCount} wacht op jou`, else `{openCount} open`
- **AND** the client has four open tickets, one of them waiting on the client
- **WHEN** the client opens the tickets page
- **THEN** the title reads "4 open, 1 wacht op jou"

#### Scenario: Nothing waits on the client
- **GIVEN** the same head
- **AND** the client has three open tickets, none waiting on the client
- **WHEN** the client opens the tickets page
- **THEN** the title reads "3 open"

#### Scenario: Nothing is open
- **GIVEN** the same head
- **AND** every ticket of the client is closed
- **WHEN** the client opens the tickets page
- **THEN** the title is the page's own label
