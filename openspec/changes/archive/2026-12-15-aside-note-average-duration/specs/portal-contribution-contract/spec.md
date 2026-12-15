## ADDED Requirements

### Requirement: A side-column note may show the mean time between two moments of its rows

A count in a side-column note's `counts` MAY carry `average: {from, to}`. Its
placeholder SHALL then read the mean time from `from` to `to` over the rows the
count takes, leaving out rows without both moments or with `to` before `from`.
With no measured row it SHALL read "–". A malformed `average` SHALL leave the
count out.

#### Scenario: The reply time this month

- **GIVEN** mijn-conduction's "Deze maand" note with `replyTime: {since: {field: occurredAt, period: month}, average: {from: occurredAt, to: firstResponseAt}}`
- **AND** two tickets reported this month, answered after 60 and 140 minutes, and one not answered yet
- **WHEN** a contact opens the ticket list in Dutch
- **THEN** the note reads "Reactietijd" over "1u 40"

#### Scenario: Nothing answered yet

- **GIVEN** the same note and no ticket of this month with a first answer
- **WHEN** the ticket list opens
- **THEN** the note reads "Reactietijd" over "–", never "0"

#### Scenario: A longer wait reads in days

- **GIVEN** the same note and a mean of 50 hours
- **WHEN** the ticket list opens in Dutch
- **THEN** the note reads "2d 2u"
