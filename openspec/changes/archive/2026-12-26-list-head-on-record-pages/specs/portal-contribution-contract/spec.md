## ADDED Requirements

### Requirement: A page that owns its heading draws the portal's page head while it lists

When a contributed page owns its heading (its record's name is the h1, `record.heading: record`),
the shell MUST hand it the portal's `pageHeads` entry for that page: its eyebrow, its lede and its
buttons. While no record is open, the page MUST draw that eyebrow above its title, the lede under it
and the buttons beside it, each button opening its call to action or its route as the shell's head
buttons do. Those buttons MUST count as the page head's, so the table draws no export button of its
own and a form kept behind a button draws no button of its own. Once a record is open, the record's
own head stands and the list head's buttons are not drawn.

#### Scenario: Board conduction/PtTickets
- **GIVEN** Mijn Conduction's `pipelinq:organisationRequests` head carries the eyebrow "Support · {organisationName}" and the buttons Exporteren (export) and Nieuw ticket (createRequest)
- **WHEN** a client of Gemeente Zuiddrecht opens Tickets
- **THEN** "SUPPORT · GEMEENTE ZUIDDRECHT" stands over the title and Exporteren and Nieuw ticket beside it
- **AND** the list card carries no Exporteren of its own and no Nieuw ticket button under it
- **WHEN** they press Nieuw ticket
- **THEN** the form "Een verzoek indienen namens je organisatie" opens

#### Scenario: A ticket is open
- **GIVEN** the client opens ticket T-2026-0866
- **THEN** the ticket's own head stands, without the list head's buttons
