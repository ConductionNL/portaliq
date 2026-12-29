## ADDED Requirements

### Requirement: Account cards may carry a line under their heading (REQ-SOA-001)

The own-account card and the language cards each take an optional `intro` string and show it as one line, only when it is set.

#### Scenario: The account page explains the details and the language

- GIVEN the Dutch or English `/account` page of Mijn Conduction
- WHEN its widgets are read
- THEN `nlOwnAccount` and `nlLanguageNav` both carry a non-empty `intro`

#### Scenario: A card without an intro is unchanged

- GIVEN a placement that sets no `intro`
- WHEN the widget renders
- THEN no intro line is drawn
