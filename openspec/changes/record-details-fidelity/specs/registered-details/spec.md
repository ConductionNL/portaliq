## MODIFIED Requirements

### Requirement: My details may show the record the account is linked to

The record's data SHALL carry `_updated`, the moment it last changed: the entity's own updated moment, else the
`updated` (then `created`) moment of its `@self` metadata, given as a date or a parsable text. Without any, the
record MUST carry no `_updated` and the line above the title is left out. A card made only of notes SHALL draw a
rule under its heading, as between its notes.

#### Scenario: A record from a magic table
- **WHEN** the linked record's entity has no updated moment but its `@self` says `updated: 2026-12-06T09:14:00+00:00`
- **THEN** the line above the title reads "Handelsregister · bijgewerkt vandaag, 09.14 uur" on that day

#### Scenario: A card of notes
- **WHEN** the side column shows "Andere registers" with three notes
- **THEN** a rule runs under the heading and between the notes, 12px above and below each
