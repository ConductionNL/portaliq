# client-environment-status: delta for environment-handover-list-commonground

## ADDED Requirements

### Requirement: The commonground environment page lists the open handovers

The access-details card of the mijn-commonground environment page SHALL list the visitor's own keepiq credential handovers that still wait for them, with how many are ready to view beside its heading, and SHALL never show a secret value. Without open handovers it SHALL show its text and link only.

#### Scenario: The card lists the open handovers

- GIVEN board commonground/PtEnvironment, the "Toegangsgegevens" card in the side column
- WHEN a signed-in client with keepiq `credentialHandovers` opens the environment page at 1440 px, in Dutch and in English
- THEN the card shows "{n} staan klaar" beside its heading and one line for each open handover, read from the client's own handovers
- AND no secret value is ever shown in the card

#### Scenario: No handovers

- GIVEN a client without open handovers
- WHEN the page is opened
- THEN the card shows its text and link, with no count and no list

### Requirement: The commonground environment page shows the planned update

The side column of the mijn-commonground environment page SHALL show the next planned update of the environment as a card headed "Update gepland" (in English "Update planned"), above the access-details card, with a link to move it.

#### Scenario: The planned update sits in the side column

- GIVEN board commonground/PtEnvironment, the "Update gepland" card
- WHEN a signed-in client with a planned update opens the environment page at 1440 px, in Dutch and in English
- THEN the card shows the planned update under the heading "Update gepland" or "Update planned", with a link "Verplaatsen" or "Move" to the move-maintenance page
