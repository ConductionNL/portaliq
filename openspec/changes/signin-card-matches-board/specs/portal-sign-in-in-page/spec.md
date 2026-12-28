## ADDED Requirements

### Requirement: Mijn Zuiddrecht's account card SHALL match board portaliq/SignIn

The "Met een account" card of Mijn Zuiddrecht SHALL hold the e-mail and password fields itself, with "Inloggen met passkey", "Account aanmaken" and "Een zaak volgen met het zaaknummer" below them, and the eHerkenning card SHALL carry the board's icon.

#### Scenario: The account card of Mijn Zuiddrecht holds its fields

- **GIVEN** the Mijn Zuiddrecht sign-in page
- **WHEN** it loads
- **THEN** the "Met een account" card has inline "E-mailadres" and "Wachtwoord" fields, an "Inloggen" button and "Wachtwoord vergeten", in Dutch and in English
- **AND** the example set sets the same card on an installed portal, with registration for residents on

@e2e exclude covered in part by tests/Unit/Settings/ZuiddrechtAccountCardSignsInOnThePageTest.php (phpunit: the site file and the example set give the card the password form and its labels). Not asserted yet: the rendered card, the passkey button and the case-number link

#### Scenario: The eHerkenning card carries the board's icon

- **GIVEN** the Mijn Zuiddrecht sign-in page
- **THEN** the eHerkenning card shows the board's lock icon

@e2e exclude covered in part by tests/sign-in-card-icon-over-mark.spec.mjs (node: the component's markText draws a named icon instead of the eH tile, and the site file names the lock in Dutch and English). Not asserted: the rendered card
