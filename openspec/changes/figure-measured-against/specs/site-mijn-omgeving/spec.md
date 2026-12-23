## ADDED Requirements

### Requirement: A figure may be measured against a second source

A key figure MAY declare `against`, a second source with an `app`, a
`collection` and a `field` (and optionally `aggregate`, `format` and `where`),
read like a field figure. Once both the figure's number and the other value
are known, the portal SHALL fill `{against}` in the figure's `noteFrom` with
the other value in its own format and `{left}` with what remains of it, never
below zero. A state rule with `share: true` SHALL hold its `from` and `below`
against the figure's number as a percentage of the other value. While the
other value is unknown, unreadable or zero, the plain `note` SHALL stand and
no share rule SHALL hold. Each collection SHALL be read once per block.

#### Scenario: Storage measured against the contracted storage

- **GIVEN** a storage figure of 1,84 TB measured against a subscription of 2 TB, with the note "van {against}" and the share rule `from 90: Bijna vol (warn)`
- **WHEN** the block shows it
- **THEN** its note reads "van 2 TB" and its chip reads "Bijna vol" in the warning tone

#### Scenario: Seats left

- **GIVEN** a users figure of 412 measured against 420 seats, with the note "{left} licenties vrij"
- **WHEN** the block shows it
- **THEN** its note reads "8 licenties vrij"

#### Scenario: The other source is unknown

- **GIVEN** the same storage figure while the subscription cannot be read
- **WHEN** the block shows it
- **THEN** its note is its plain note and no share rule holds
