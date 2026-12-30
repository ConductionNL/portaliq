## ADDED Requirements

### Requirement: An operator administrator sets each client organisation's sign-in link (REQ-COU-007)

An operator administrator of a portal SHALL be able to set, for each client organisation of the
portal's operator organisation, the identity provider, the e-mail domain and the date it applies from,
and to remove it. The link SHALL be stored in the operator organisation's presentation override under
`clientSignIn.<client organisation>`, where the team page reads it (REQ-COU-006), and the rest of the
override SHALL stay as it was. Who may set it SHALL be checked on the server; anyone else SHALL be
refused and the link SHALL stay unchanged. A client organisation key that is not a plain identifier, a
provider with markup or control characters, a domain that is not a host name, or a date that is not a
calendar date (YYYY-MM-DD) SHALL be refused, and nothing SHALL be written.

#### Scenario: The operator sets a client's sign-in link
- **GIVEN** an operator administrator and the client organisation Gemeente Zuiddrecht
- **WHEN** she sets provider Entra ID, domain `zuiddrecht.nl` and the date 2 May 2024 for Zuiddrecht and saves
- **THEN** Zuiddrecht's administrator reads that link on the team page
- @e2e exclude covered by tests/Unit/Service/ClientSignInSettingsTest.php::testTheOperatorSetsAClientsSignInLink until the settings screen lands

#### Scenario: The operator removes a link
- **GIVEN** a client organisation with a sign-in link
- **WHEN** the operator removes it and saves
- **THEN** the client's team page says the organisation signs in with portal accounts
- @e2e exclude covered by tests/Unit/Service/ClientSignInSettingsTest.php::testTheOperatorRemovesALink until the settings screen lands

#### Scenario: Only an operator administrator may change it
- **GIVEN** a staff member who is not an operator administrator
- **WHEN** they try to save a sign-in link
- **THEN** the save is refused and the link is unchanged
- @e2e exclude covered by tests/Unit/Controller/ClientSignInSettingsControllerTest.php::testANonAdministratorIsRefusedAndNothingIsWritten
