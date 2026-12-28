## ADDED Requirements

### Requirement: A row's sub line may name the time of a moment

A place in a row's sub line (`subtitleTemplate`, `subtitleTemplates`) MAY end
in `:time`. When its value is a date-time, the portal SHALL write its day as
the sub line writes a day, followed by its clock time in hours and minutes in
the page language. When its value is a date without a time, the portal SHALL
write the day alone. A part of the sub line whose place holds no day SHALL be
left out, as for any empty place. The server SHALL keep such a sentence only
when the place's field is one the collection projects, as for any place.

#### Scenario: Joris sees when Fatima opened the item

- **GIVEN** a handover list whose sub line for `shown` reads "{revealedByName} · {revealedAt:time}"
- **AND** an item Fatima el Idrissi revealed on 23 December at 09:48:12
- **WHEN** the list shows it on a Dutch page in December
- **THEN** its sub line reads "Fatima el Idrissi · 23 december om 09:48"

#### Scenario: A date without a time

- **GIVEN** the same sub line on a row whose `revealedAt` is "2026-12-23"
- **WHEN** the list shows it
- **THEN** its sub line reads "Fatima el Idrissi · 23 december"

#### Scenario: A time place on a field the collection does not project

- **GIVEN** a collection that projects `revealedByName` and `revealedAt`
- **WHEN** a block declares the sub line "{revealedByName} · {sentAt:time}"
- **THEN** the server keeps no such sub line
