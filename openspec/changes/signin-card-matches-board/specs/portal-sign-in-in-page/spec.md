## ADDED Requirements

### Requirement: Mijn Zuiddrecht's account card SHALL match board portaliq/SignIn

The "Met een account" card of Mijn Zuiddrecht SHALL hold the e-mail and password fields itself, with "Een zaak volgen met het zaaknummer" below them, and the eHerkenning card SHALL carry the board's icon. Zuiddrecht has self-registration off, so its card SHALL NOT show "Account aanmaken", although the board draws it (Ruben, 29 Dec 2026). "Inloggen met passkey" waits on passkey sign-in (portaliq#5742).

#### Scenario: The account card of Mijn Zuiddrecht holds its fields

- **GIVEN** the Mijn Zuiddrecht sign-in page
- **WHEN** it loads
- **THEN** the "Met een account" card has inline "E-mailadres" and "Wachtwoord" fields, an "Inloggen" button and "Wachtwoord vergeten", in Dutch and in English
- **AND** the example set sets the same card on an installed portal, with residents admitted through the resident group

@e2e exclude covered in part by tests/Unit/Settings/ZuiddrechtAccountCardSignsInOnThePageTest.php (phpunit: the site file and the example set give the card the password form and its labels). Not asserted yet: the rendered card and the case-number link

#### Scenario: The eHerkenning card carries the board's icon

- **GIVEN** the Mijn Zuiddrecht sign-in page
- **THEN** the eHerkenning card shows the board's lock icon

@e2e exclude covered in part by tests/sign-in-card-icon-over-mark.spec.mjs (node: the component's markText draws a named icon instead of the eH tile, and the site file names the lock in Dutch and English). Not asserted: the rendered card

#### Scenario: A portal without self-registration shows no "Account aanmaken"

- **GIVEN** a portal that names a resident group and sets `authentication.registration.selfService` to false, on an instance where the registration app fills that group
- **WHEN** its sign-in page loads
- **THEN** the account card shows no "Account aanmaken" link
- **AND** members of the resident group still sign in as residents
- **AND** Mijn Zuiddrecht's site file and example set set `selfService` to false

@e2e exclude covered by tests/Unit/Service/Identity/NextcloudAccountRegistrationTest.php::testSelfServiceOffShutsTheDoor (phpunit: no register link with the toggle off, the resident group kept, the link back with it on) and tests/Unit/Settings/ZuiddrechtAccountCardSignsInOnThePageTest.php (phpunit: both Zuiddrecht files turn it off). Not asserted: the rendered card
