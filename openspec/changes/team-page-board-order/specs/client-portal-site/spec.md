## ADDED Requirements

### Requirement: The team page of mijn-conduction follows board PtTeam

The team page of mijn-conduction MUST show the team and the organisation card, and MUST NOT show the person's own account card or the notices card, which belong to the account page (board conduction/PtAccount). Its rail MUST jump to the team and the organisation card and link to the account page. The organisation card MUST list the organisation's name, customer number, domain and billing address, read from pipelinq's `clientOrganisation`, in Dutch and English.

#### Scenario: A client administrator opens the team page
- GIVEN mijn-conduction installed and a client administrator signed in
- WHEN the team page opens in Dutch
- THEN it shows the team and below it the card Organisatie with Organisatie, Klantnummer, Domein and Factuuradres
- AND it shows no Je account card and no Meldingen card
- @e2e exclude covered by tests/own-account.spec.mjs (node) until the signed-in render

#### Scenario: The account page keeps the own cards
- GIVEN the same portal
- WHEN the account page opens in Dutch or English
- THEN it shows the own account card and the notices card
- @e2e exclude covered by tests/own-account.spec.mjs (node)
