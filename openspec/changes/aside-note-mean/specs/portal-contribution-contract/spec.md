## ADDED Requirements

### Requirement: A side-column note may show the mean of a number of its rows

A count in a side-column note's `counts` MAY carry `mean: {field}`. Its
placeholder SHALL then read the mean of that field's numbers over the rows the
count takes, with one decimal in the page language, and "–" when no row holds a
number. A malformed `mean` SHALL leave the count out.

#### Scenario: This month's satisfaction

- **GIVEN** mijn-conduction's "Deze maand" note with `satisfaction: {since: {field: occurredAt, period: month}, mean: {field: satisfaction}}`
- **AND** two tickets of this month rated 5 and 4.6 and one not rated
- **WHEN** a contact opens the ticket list in Dutch
- **THEN** the note reads "Tevredenheid" over "4,8"

#### Scenario: Nothing rated yet

- **GIVEN** the same note and no rated ticket this month
- **WHEN** the ticket list opens
- **THEN** the note reads "Tevredenheid" over "–"
