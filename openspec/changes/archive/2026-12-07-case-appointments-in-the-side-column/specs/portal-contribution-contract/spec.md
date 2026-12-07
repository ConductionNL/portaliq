# portal-contribution-contract

## ADDED Requirements

### Requirement: A collection may declare the appointments of one record

A collection MAY declare `appointments: {label, provider}`, where `provider` is a plain method name on
the contributing app's provider. A malformed declaration MUST be dropped, leaving the collection without
the key.

#### Scenario: a sound declaration

- WHEN a collection declares `appointments: {label: "Afspraak", provider: "caseAppointments"}`
- THEN the normalised collection carries exactly that label and provider

#### Scenario: a declaration without a sound provider

- WHEN a collection declares `appointments` without a provider, or with a name that is not a plain method
- THEN the normalised collection has no `appointments` key

### Requirement: One record's appointments are served to the person it is about

`GET /portal/api/collections/{register}/{schema}/{id}/appointments` MUST prove the session, the
collection, its minTrust, the declaration and the record's ownership before the provider is asked, and
MUST answer `{label, appointments}` with each appointment `{title, location, start, end}`. An entry
without a title or a start MUST be dropped; at most 10 MUST be served. A read that fails MUST answer 502,
not an empty list.

#### Scenario: a foreign record

- WHEN the subject asks for the appointments of a record that is not theirs
- THEN the answer is 404 and the provider is not asked

### Requirement: An appointments block draws an appointment as a date tile, a title, a line and a badge

An `appointments` block MUST draw each appointment as a date tile (the short month over the day of the
month), its title, one line of when and where ("30 november, 11.00 uur · KVK-kantoor Utrecht, balie 2";
the place alone when there is no date, the day alone when there is no place) and a badge: "Geweest" once
its end (or, without one, its start) has passed, else "Gepland".

#### Scenario: an appointment that has been

- GIVEN an appointment on 30 November 11.00 at "KVK-kantoor Utrecht, balie 2", read in December
- THEN the card shows the tile "nov 30", the title, that line and the badge "Geweest"

### Requirement: A record without appointments draws no card

An `appointments` block whose record has no appointments MUST draw nothing: no heading and no empty
state. A read that failed MUST say so, with a retry.

#### Scenario: a case without appointments

- WHEN the record's appointments come back empty
- THEN the block renders nothing at all

### Requirement: A side column note may stand above the blocks

A note placed in the side column MAY declare `at: top`, which puts it above the blocks placed there. A
note without `at`, or with another value, MUST stand under them, as every side-column note did before.

#### Scenario: the term over the appointment

- GIVEN the side column holds an appointments block and a note with `at: top`
- THEN the note is drawn above the block
