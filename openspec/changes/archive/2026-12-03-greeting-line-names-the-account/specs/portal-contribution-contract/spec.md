## ADDED Requirements

### Requirement: A portal may word a line under the greeting (REQ-GL-002)

A portal MAY name `greetingLine`, a sentence with `{placeholders}`. The greeting block on /mijn
SHALL show it under the greeting with every placeholder filled from the session's
`organisationFacts` (and `organisationName`), and SHALL NOT show it when it is empty or a
placeholder has no value.

#### Scenario: The business overview
- **GIVEN** portal `mijn-kvk` with `greetingLine` "Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}."
- **AND** Fenna's session names Bakkerij De Gouden Korst with `kvkNumber` 90012345
- **WHEN** she opens /mijn
- **THEN** under the greeting reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90012345."

#### Scenario: A value missing
- **GIVEN** the same line and a session without `kvkNumber`
- **THEN** no line is shown

#### Scenario: A portal without a line
- **GIVEN** a portal without `greetingLine`
- **THEN** the greeting is drawn as before
