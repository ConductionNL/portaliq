## MODIFIED Requirements

### Requirement: An unavailable source says so (REQ-IRD-003)

When the lookup source is missing, unconfigured or down, the portal SHALL show
that the details cannot be shown right now, and SHALL NOT show an empty record
as if the registration held nothing. The log line SHALL name the cause and
SHALL NOT contain the identifier. When the way in carries no registration
identifier at all and other apps' sections fill the page, the page SHALL say
nothing about registered details, since there is no record to miss; a source
that fails SHALL still say so.

#### Scenario: The BRP source is down
- **GIVEN** the OpenConnector source `brp-haalcentraal` is not reachable
- **WHEN** a resident opens "My details"
- **THEN** they read "Uw gegevens uit de basisregistratie kunnen nu niet worden getoond." (board MyDetails) and the log holds the cause without the BSN

#### Scenario: A customer portal's e-mail sign-in has no registration to miss
@e2e exclude pinned by `tests/registered-details.spec.mjs`; checked live on Nextcloud 34 + PostgreSQL 16
- **GIVEN** Mijn Zuidwaard, where Wilma Brands signs in with an e-mail link that carries no BSN or KvK number, and other apps add her installations, access notes and billing to Mijn gegevens
- **WHEN** she opens Mijn gegevens
- **THEN** no line says the portal cannot show registered details, as board zuidwaard/PtAccount; her sections follow the heading and its sentence
