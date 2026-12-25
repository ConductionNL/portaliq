## ADDED Requirements

### Requirement: A side-column note may count the rows of its collection

A side-column note MAY declare `counts`, a map from a placeholder name to a
count `{where?, since?}`. The portal SHALL replace `{name}` in the note's text
with the number of the note's collection rows loaded on the page that match:
`where.field` one of `where.in`, and `since.field` in the current calendar
month when `since.period` is `month`.

#### Scenario: Tickets reported and resolved this month

- **GIVEN** a note on `clientRequests` with text `Gemeld | {reported}` and `Opgelost | {resolved}`, counting `reported` since `occurredAt` this month and `resolved` where `status` is `resolved` or `closed` since `occurredAt` this month
- **WHEN** the page has loaded three tickets reported this month, two of them resolved or closed, and one resolved ticket from last month
- **THEN** the note reads Gemeld 3 and Opgelost 2
- @e2e exclude covered by tests/aside-note-counts.spec.mjs 'a count takes the rows of this month that match' (node)

### Requirement: A counting note is drawn only over rows the page knows

While the rows of a counting note's collection are unknown (not on screen,
loading or failed), the portal SHALL NOT draw the note. A count with a
malformed part SHALL be left out.

#### Scenario: The rows are not loaded

- **GIVEN** a note with `counts` on `clientRequests`
- **WHEN** the tickets are still loading or failed to load
- **THEN** the note is not drawn
- @e2e exclude covered by tests/aside-note-counts.spec.mjs 'while the rows are unknown the note is not drawn; a note without counts is unchanged' (node)
