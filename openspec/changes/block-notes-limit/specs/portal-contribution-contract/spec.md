## MODIFIED Requirements

### Requirement: A portal may place a note under a contributed block

A portal MAY name `blockNotes`, at most 24 entries. The rest of the requirement is unchanged.

#### Scenario: A portal with thirteen notes
- **GIVEN** mijn-conduction names thirteen block notes, the last one "Laatste wijzigingen" beside the environment
- **WHEN** the portal object is validated against the portal schema and its notes are read
- **THEN** it is valid and all thirteen notes are kept, "Laatste wijzigingen" included

#### Scenario: A widget note with a heading and no text
- **GIVEN** the "Laatste wijzigingen" note has a title and the `nlOwnChanges` widget and no text
- **WHEN** a client opens the environment page in Dutch or English
- **THEN** the side column draws the heading and the list of changes, with no line of text
