## MODIFIED Requirements

### Requirement: The account page shows how the own sign-in is protected (REQ-IPP-007)

The portal SHALL tell a signed-in person how their own sign-in is protected (board conduction/PtAccount, Beveiliging): the way in, whether a second step is on, and where to manage it. It SHALL read only the bearer's own sign-in and SHALL take no account from the request. A broker sign-in (DigiD, eHerkenning, eIDAS, Yivi) SHALL record its way in on the session, and that way in SHALL never read `nextcloud`. Only a Nextcloud sign-in names a Nextcloud user; for every other way in the second step SHALL read unknown and the card SHALL NOT claim on or off. Backup codes alone SHALL NOT count as a second step. The answer SHALL be read only: the second step and the sessions are managed in Nextcloud's own security settings, which the card links to.

#### Scenario: A resident signed in through DigiD sees DigiD named
- **GIVEN** a resident signed in through DigiD
- **WHEN** they open the Beveiliging card
- **THEN** it says "Je logt in met DigiD." and shows no second-step row and no manage link

#### Scenario: A company signed in through eHerkenning sees eHerkenning named
- **GIVEN** a company signed in through eHerkenning
- **WHEN** they open the Beveiliging card
- **THEN** it says "Je logt in met eHerkenning."

#### Scenario: A person signed in through an e-mail link sees the e-mail link named
- **GIVEN** a person signed in through an e-mail link
- **WHEN** they open the Beveiliging card
- **THEN** it names the e-mail link, not the account of their organisation
