# client-environment-status: delta for environment-handover-list-commonground

## ADDED Requirements

### Requirement: The commonground environment page lists the open handovers

The access-details card of the mijn-commonground environment page SHALL list the visitor's own keepiq credential handovers that still wait for them, with how many are ready to view beside its heading, and SHALL never show a secret value. Without open handovers it SHALL show its text and link only.

#### Scenario: The card lists the open handovers
@e2e exclude covered in part by tests/environment-handover-list.spec.mjs 'the card lists the open handovers, ready ones first by expiry' and 'no secret value ever reaches a line' (node --test, run by check:specs): the widget's count and lines. Not covered: a signed-in render of the page; the sandbox stack has no commonground example data (task 2.1 stays open for it).

- GIVEN board commonground/PtEnvironment, the "Toegangsgegevens" card in the side column
- WHEN a signed-in client with keepiq `credentialHandovers` opens the environment page at 1440 px, in Dutch and in English
- THEN the card shows "{n} staan klaar" beside its heading and one line for each open handover, read from the client's own handovers
- AND no secret value is ever shown in the card

#### Scenario: No handovers
@e2e exclude covered in part by tests/environment-handover-list.spec.mjs 'without handovers there is no count and no line' (node --test). Not covered: a signed-in render of the page; the sandbox stack has no commonground example data (task 2.1 stays open for it).

- GIVEN a client without open handovers
- WHEN the page is opened
- THEN the card shows its text and link, with no count and no list

### Requirement: The commonground environment page shows the planned update

The side column of the mijn-commonground environment page SHALL show the next planned update of the environment as a card headed "Update gepland" (in English "Update planned"), above the access-details card, with a link to move it.

#### Scenario: The planned update sits in the side column
@e2e exclude covered in part by tests/environment-handover-list.spec.mjs 'mijn-commonground puts the planned update above the access-details card' (node --test): the planned-update card stands above the access-details card in mijn-commonground's side column. Not covered: a signed-in render of the page; the sandbox stack has no commonground example data (task 2.1 stays open for it).

- GIVEN board commonground/PtEnvironment, the "Update gepland" card
- WHEN a signed-in client with a planned update opens the environment page at 1440 px, in Dutch and in English
- THEN the card shows the planned update under the heading "Update gepland" or "Update planned", with a link "Verplaatsen" or "Move" to the move-maintenance page
