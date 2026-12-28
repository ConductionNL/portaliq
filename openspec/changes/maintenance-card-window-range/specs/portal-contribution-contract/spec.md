## ADDED Requirements

### Requirement: The maintenance card may title the window as its time span

A maintenance card with `cardTitle: window` SHALL title the next window with
its day and its start and end times when both fall on the same day, and SHALL
start its text with the products the window updates and their new versions.
A card link MAY name a `field` of the window; the site SHALL open the http(s)
address that field holds, and the link's own address otherwise.

#### Scenario: The board's maintenance window
- **GIVEN** a planned window on Friday 18 December from 20:00 to 22:00 updating Nextcloud to 32.0.0, Dossiq to 2.5.0 and OpenRegister to 3.2.0, 15 minutes down
- **WHEN** the card with `cardTitle: window` is drawn in Dutch
- **THEN** its title reads "Vrijdag 18 december, 20.00 tot 22.00"
- **AND** its text reads "Nextcloud 32, Dossiq 2.5 en OpenRegister 3.2. Je omgeving is 15 minuten niet bereikbaar."

#### Scenario: The runbook link
- **GIVEN** the window holds a runbookUrl and the card's "Lees het draaiboek" link names `field: runbookUrl`
- **WHEN** the client opens it
- **THEN** the runbook opens
