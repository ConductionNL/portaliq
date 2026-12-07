## ADDED Requirements

### Requirement: A record trail's offset moves the page
When a set opts in to record-cards and sets a record trail offset, the portal SHALL move the record page by that
offset, so the head card stands one row gap under the trail's foot whatever the page's layout (with or without an
aside).

#### Scenario: The Mijn KVK case page
- **GIVEN** the kvk set (record-cards on, trail offset -24px)
- **WHEN** Fenna opens HR-2026-0412
- **THEN** the trail stands 24px under the header and is 20px tall
- **AND** the head card stands 24px under the trail

#### Scenario: A set without record-cards
- **GIVEN** a set that does not opt in to record-cards
- **WHEN** a record page opens
- **THEN** its trail and head stand where they stood before
