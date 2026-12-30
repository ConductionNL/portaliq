# Portal contribution contract

## ADDED Requirements

### Requirement: A row's sub line may name the time of day of a date-time

A place in a row's sub line (`subtitleTemplate`, `subtitleTemplates`) MAY end in `:time`. When its value is a date-time that is not at midnight, the portal SHALL write the day in words and the time of day in the page language, separated by a space and with no seconds. When its value is a plain date, or a date-time at midnight, the portal SHALL write the day only. A place without `:time` SHALL keep writing a day only, whatever its value holds.

#### Scenario: A date-time place shows its time

- **GIVEN** a `display: rows` block whose sub line reads "{revealedByName} · {revealedAt:time}"
- **AND** a row whose `revealedAt` is 2026-12-12T09:48:12
- **WHEN** the row is drawn on a Dutch page
- **THEN** its sub line reads "Fatima el Idrissi · 12 december 09:48"

#### Scenario: A date-only field stays a day

- **GIVEN** the same sub line and a row whose `revealedAt` is 2026-12-12
- **WHEN** the row is drawn
- **THEN** its sub line reads "Fatima el Idrissi · 12 december"

#### Scenario: A plain place keeps writing a day

- **GIVEN** a sub line that reads "{revealedByName} · {revealedAt}" and a row whose `revealedAt` is 2026-12-12T09:48:12
- **WHEN** the row is drawn
- **THEN** its sub line reads "Fatima el Idrissi · 12 december"
