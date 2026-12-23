## ADDED Requirements

### Requirement: A list may number its rows

A collection block drawn as a list MAY declare `numbered: true` in its
`rows`. The portal SHALL then lead each row with its place in the list
(1, 2, 3, ...) in a badge coloured by the row's status tone, and SHALL hide the
badge from assistive technology, since the list itself already conveys the
order. Without `numbered`, or with any value other than `true`, the rows SHALL
have no badge.

#### Scenario: Open tickets on the start page

- **GIVEN** an Open tickets list with `numbered: true` and the status tone `warning` for `awaiting_customer`
- **WHEN** it shows a ticket waiting on the client and two in progress
- **THEN** the rows lead with 1 in the warning tone, then 2 and 3 in the neutral tone

#### Scenario: Not numbered

- **GIVEN** the same list without `numbered`
- **WHEN** it shows its rows
- **THEN** no row has a number badge
