## ADDED Requirements

### Requirement: A field config may read a moment as a date

A collection's `fieldConfigs.<field>.format` MAY be `date`. A field with that
format and no column of its own SHALL read as a date on the detail card, and
the contribution normaliser SHALL keep the format.

#### Scenario: The first answer reads as a date

- **GIVEN** `clientRequests` declares `fieldConfigs.firstResponseAt: {label: "Eerste antwoord", format: "date"}` and no column for it
- **WHEN** a ticket with `firstResponseAt` `2026-12-02T11:30:00+00:00` opens
- **THEN** its card reads "Eerste antwoord" over the date, not the ISO string
