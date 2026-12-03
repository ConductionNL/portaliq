## ADDED Requirements

### Requirement: Portaliq ships a business portal example site (REQ-EXS-KVK-001)

Portaliq SHALL ship the example site `mijn-kvk`: a published portal `mijn-kvk` of organisation
`kvk` with theme `kvk`, open to visitors (`public`) and offering only the `nextcloud` way in, and a start page `/` with the start
board's copy (heading "Inloggen bij Mijn KVK", the intro, three points, a sign-in card, six tasks
under "Wil je iets regelen zonder in te loggen?" and "Hulp nodig?"). Every name and number in it
SHALL be fictional.

#### Scenario: Installing the site
- **WHEN** an administrator runs `occ portaliq:example-site:install mijn-kvk`
- **THEN** the portal `mijn-kvk` and its start page exist, and the list of installable sites names `mijn-kvk`

#### Scenario: A business signs in
- **GIVEN** the site is installed and a clerk made an account for Bakkerij De Gouden Korst
- **WHEN** Fenna chooses "Inloggen met je account" and signs in with that account
- **THEN** she lands on her overview of Mijn KVK

#### Scenario: The overview names the organisation
- **GIVEN** Fenna signed in with the account made for Bakkerij De Gouden Korst
- **WHEN** her overview opens
- **THEN** the resident menu opens with "Je bent ingelogd voor" and "Bakkerij De Gouden Korst"
