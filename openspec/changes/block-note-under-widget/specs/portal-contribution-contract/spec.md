## ADDED Requirements

### Requirement: A note under a block may draw a live widget

A portal's `blockNotes` entry without a `place` stands under the block it
names. When it names a `widget`, the page MUST draw that widget under the
note's title and above its text, as it does for a note in the side column.

#### Scenario: storage and users under the environment

- **GIVEN** mijn-conduction's note 'Opslag en gebruikers' on stackiq's `clientEnvironments` with widget `nlOwnUsage`
- **WHEN** a client opens their environment
- **THEN** under the environment the note shows the storage and the users in use, then 'Back-ups tellen niet mee. Meer nodig? Vraag het aan via een ticket.'
- @e2e exclude covered by tests/environment-notes.spec.mjs (node)
