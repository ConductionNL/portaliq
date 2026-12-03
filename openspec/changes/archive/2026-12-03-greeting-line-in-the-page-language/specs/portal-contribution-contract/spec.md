## ADDED Requirements

### Requirement: The greeting line and the menu card follow the page language (REQ-GL-003)

A portal MAY declare `greetingLines` and `residentMenu.cardLabels`: the line under the greeting and
the resident menu's card label per language code (`en`, `en-GB`), the line with the same braces as
`greetingLine`. The site SHALL show the entry of the page language, else the entry of its base
language (`en` for `en-GB`), else `greetingLine` / `cardLabel`. An entry that is not text or whose
key is not a language code SHALL be left out.

#### Scenario: The English page
- **GIVEN** portal `mijn-kvk` with `greetingLine` "Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}." and `greetingLines.en` "You are logged in for {organisationName}, KVK number {kvkNumber}."
- **AND** `residentMenu.cardLabel` "Je bent ingelogd voor" and `cardLabels.en` "You are logged in for"
- **WHEN** Fenna, signed in for Bakkerij De Gouden Korst, reads the overview in English
- **THEN** the line reads "You are logged in for Bakkerij De Gouden Korst, KVK number 90412736."
- **AND** the menu card reads "You are logged in for" above the company's name

#### Scenario: A language without its own line
- **GIVEN** the same portal
- **WHEN** Fenna reads the overview in Dutch, or in French
- **THEN** the line reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736."
