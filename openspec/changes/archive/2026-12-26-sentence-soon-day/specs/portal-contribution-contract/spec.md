## ADDED Requirements

### Requirement: A row's sub line may name a day only when it is today or tomorrow

A place in a row's sub line (`subtitleTemplate`, `subtitleTemplates`) MAY end
in `:soon`. When its value is a day that is today or tomorrow, the portal SHALL
write the page language's word for it ("vandaag", "morgen"). For any other day,
or a value that is no day, the part of the sub line that holds the place SHALL
be left out, as for any empty place.

#### Scenario: The answer is due today

- **GIVEN** an open-tickets list whose sub line reads "{reference} · {handlerName} werkt eraan · {agreement.dueAt:soon} antwoord"
- **AND** ticket T-2026-0412, handled by Joris, whose answer is due today at 17:00
- **WHEN** the list shows it on a Dutch page
- **THEN** its sub line reads "T-2026-0412 · Joris werkt eraan · vandaag antwoord"

#### Scenario: The answer is due later

- **GIVEN** the same list and ticket T-2026-0420, handled by Joris, whose answer is due in two days
- **WHEN** the list shows it
- **THEN** its sub line reads "T-2026-0420 · Joris werkt eraan"
