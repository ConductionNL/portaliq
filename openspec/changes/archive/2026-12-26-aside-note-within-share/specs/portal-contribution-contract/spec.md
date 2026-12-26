## ADDED Requirements

### Requirement: A side-column note may show the share of its rows done within a time

A note count MAY declare `within: {from, to, minutes}`. The portal SHALL
replace `{name}` with the whole percentage of the counted rows holding both
moments whose `to` came at most `minutes` after `from`, and with '–' when no
row holds both. A line of a `rows` note MAY carry a fourth part after ` | `;
when that part, filled, reads as a percentage from 0 to 100 the portal SHALL
draw it as a bar in the row, and SHALL draw no bar otherwise.

#### Scenario: First responses within four hours

- **GIVEN** a `rows` note on `clientRequests` with the line `Eerste reactie | < 4 uur | Gemiddeld {replyTime} deze maand | {onTime}`, counting `onTime` since `occurredAt` this month within 240 minutes from `occurredAt` to `firstResponseAt`
- **WHEN** the page has loaded four tickets this month answered after 1, 2, 3 and 6 hours
- **THEN** the row draws a bar three quarters full, labelled 75%

#### Scenario: Nothing measured

- **GIVEN** the same note
- **WHEN** no ticket this month has a first response
- **THEN** the row reads its head, target and line under it, without a bar
