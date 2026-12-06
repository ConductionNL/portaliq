## ADDED Requirements

### Requirement: The organisation card's note may name the company's facts

The overview's organisation card SHALL fill `{fact}` and `{fact|date}` placeholders in its note from the company's facts in the session. A note whose every placeholder has no value MUST be left out; a note without placeholders MUST read as written.

#### Scenario: Fenna's registration date
- **WHEN** Fenna's account carries the fact registeredOn 2026-12-03 and the kvk site's note reads "Ingeschreven op {registeredOn|date}"
- **THEN** the card closes with "Ingeschreven op 3 december 2026"

#### Scenario: No such fact
- **WHEN** the account carries no registeredOn
- **THEN** the card shows no note
