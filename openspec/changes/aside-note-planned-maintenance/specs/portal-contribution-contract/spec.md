## ADDED Requirements

### Requirement: A side-column note may draw several live widgets

A portal's `blockNotes` entry MAY give `widget` as a list of at most three
public site widgets. The note MUST draw them in the given order under its
title. Entries that are not a public widget MUST be dropped; entries past the
third MUST be dropped.

#### Scenario: state and maintenance in one card

- **GIVEN** mijn-commonground's note 'Storingen en onderhoud' with widgets `nlOwnHealth` then `nlOwnMaintenance`
- **WHEN** Sanne opens the tickets page
- **THEN** the card shows the state of her environment and under it the next planned maintenance

#### Scenario: an ill-formed entry in the list

- **GIVEN** a note whose widget list holds `mijnCases` between two public widgets
- **THEN** the note draws the two public widgets only
- @e2e exclude covered by PortalBlockNotesTest::testAnAsideNoteKeepsAListOfAtMostThreeWidgets (phpunit)

### Requirement: A side-column note may show the next planned maintenance

The public widget `nlOwnMaintenance` MUST show the earliest maintenance window
of the visitor's own environment whose status is planned and that is not yet
over, in one line: the moment, what changes (the Nextcloud update's version,
else the window's title) and the downtime. Without such a window it MUST say
that no maintenance is planned. It MUST read only the visitor's own rows
through the subject-scoped read; signed out it MUST read nothing.

#### Scenario: the next update

- **GIVEN** a planned window on Sunday 20 December at 02.00 updating Nextcloud to 33.0.2 with 10 minutes downtime
- **WHEN** the page is in Dutch
- **THEN** the line reads 'Gepland: zo 20 dec 02.00 uur, update naar 33.0.2, 10 minuten.'
- @e2e exclude covered by tests/own-maintenance.spec.mjs 'the line reads as the board in Dutch and English' (node)

#### Scenario: nothing planned

- **GIVEN** only completed or cancelled windows
- **THEN** the line reads 'Geen onderhoud gepland.'
- @e2e exclude covered by tests/own-maintenance.spec.mjs 'no window says nothing is planned' (node)
