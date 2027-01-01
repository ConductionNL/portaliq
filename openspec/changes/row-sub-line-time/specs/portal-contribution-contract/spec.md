## ADDED Requirements

### Requirement: The server keeps a sub line with a `:time` place

A place in a row's sub line (`subtitleTemplate`, `subtitleTemplates`) MAY end
in `:time`. The server SHALL keep such a sentence when the place's field is one
the collection projects, as for any place, and SHALL keep no such sentence
when it is not. How the site writes the place is the `sentence-date-time`
requirement.

#### Scenario: Joris sees when Fatima opened the item

- **GIVEN** a handover list whose sub line for `shown` reads "{revealedByName} · {revealedAt:time}", on a collection that projects both fields
- **AND** an item Fatima el Idrissi revealed on 23 December at 09:48:12
- **WHEN** the list shows it on a Dutch page in December
- **THEN** the server keeps the sub line and it reads "Fatima el Idrissi · 23 december 09:48"

#### Scenario: A time place on a field the collection does not project

- **GIVEN** a collection that projects `revealedByName` and `revealedAt`
- **WHEN** a block declares the sub line "{revealedByName} · {sentAt:time}"
- **THEN** the server keeps no such sub line
