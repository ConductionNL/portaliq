# client-environment-status: delta for environment-handover-list

## ADDED Requirements

### Requirement: The access-details card lists the open handovers

The access-details card of the environment page SHALL list the visitor's own keepiq credential handovers that still wait for them, one line each with its label, who sent it and its expiry or state, and SHALL show beside its heading how many are ready to view. It SHALL never show a secret value. Without open handovers it SHALL show its text and link only.

#### Scenario: The card lists the open handovers

- GIVEN board conduction/PtEnvironment, the "Toegangsgegevens" card in the side column
- WHEN a signed-in client with keepiq `credentialHandovers` opens the environment page at 1440 px, in Dutch and in English
- THEN the card shows "{n} staan klaar" beside its heading and one line for each handover (its name, who it is for, and its expiry or state), read from the client's own handovers
- AND no secret value is ever shown in the card

#### Scenario: No handovers

- GIVEN a client without handovers
- WHEN the page is opened
- THEN the card shows its text and link as it does today, with no count and no list
