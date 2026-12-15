## ADDED Requirements

### Requirement: The wizard offers the example sets and example sites the app ships

The setup status SHALL list every example set and example site the app ships as
dataset choices, after the app's own answers, a site's id prefixed `site:`.
Loading one SHALL install it, sets one at a time, and record the pick only after
it loaded. A fresh install SHALL load nothing.

#### Scenario: An admin installs the Zuiddrecht example site

- **GIVEN** OpenRegister is installed
- **WHEN** the admin loads the choice `site:zuiddrecht`
- **THEN** the site is installed and the step reports done

#### Scenario: OpenRegister is missing

- **GIVEN** OpenRegister is not installed
- **WHEN** the admin loads an example site
- **THEN** nothing is written and the pick is not recorded
