# first-time-setup Specification

## Purpose
An administrator who installs portaliq is walked through a setup wizard the app declares in its manifest. This spec covers that wizard on the server side and in the manifest: each example data set is a card that loads itself through the `load-demo-data` action, an unknown data set is refused, the pick is recorded only after a load that worked, and the setup status reports every step the manifest declares, so the wizard and the server never disagree about which steps exist.

## Requirements

### Requirement: Each example data card loads itself

The `demo-data` setup step MUST be a cards choice step with `loadAction: load-demo-data`. The setup wizard MUST NOT carry a separate run-action step that loads the picked dataset.

#### Scenario: The operator loads a dataset from its card

- GIVEN the setup wizard shows the example data cards
- WHEN the operator presses Load on a card
- THEN the wizard posts `{ "dataset": <card value> }` to `/api/setup/action/load-demo-data`
- AND the server loads that dataset
- AND the server records the dataset as the pick only after the load succeeds
- @e2e exclude covered by SetupControllerTest::testTheCardPostsItsDatasetAndTheLoadRecordsTheChoice and SetupControllerTest::testAFailedCardLoadStoresNothing (phpunit)

#### Scenario: An unknown dataset is refused

- GIVEN a dataset id that no card offers
- WHEN it is posted to `/api/setup/action/load-demo-data`
- THEN the server answers 400 with `success: false`
- AND nothing is loaded or stored
- @e2e tests/e2e/demo-data-setup-step.spec.ts

#### Scenario: A call without a body keeps working

- GIVEN a dataset was stored through `/api/setup/config`
- WHEN `/api/setup/action/load-demo-data` is called without a body
- THEN the stored dataset is loaded
- @e2e tests/e2e/demo-data-setup-step.spec.ts
- @e2e exclude covered by SetupControllerTest::testLoadReportsHowMuchLanded (phpunit)

#### Scenario: A failed load leaves the step open

- GIVEN the load of the posted dataset fails
- WHEN the server answers
- THEN the answer carries `success: false`
- AND no pick or decision is stored
- @e2e exclude needs a load that fails on a live instance; covered by tests/Unit/Controller/SetupControllerTest.php

### Requirement: Setup status reports every manifest step

`GET /api/setup/status` MUST report a `done` state for every step id in `manifest.setup.steps`.

#### Scenario: The status ids match the manifest

- GIVEN the Portaliq manifest
- WHEN an administrator reads `/api/setup/status`
- THEN `steps` holds an entry for every manifest step id
- AND the retired load step is not reported
- @e2e tests/e2e/demo-data-setup-step.spec.ts
- @e2e exclude covered by SetupControllerTest::testStatusReportsEveryManifestStepId (phpunit)

### Requirement: An administrator walks through the setup wizard (REQ-RSP-012)

After installing the app, an administrator SHALL be offered a setup wizard that walks through its steps in order: welcome, the choice to load demo data, loading it, and done. Each step SHALL be saved, so the wizard resumes where it stopped.

#### Scenario: First run with demo data
- **GIVEN** a fresh installation
- **WHEN** an administrator opens the app, chooses to load demo data and finishes the wizard
- **THEN** the demo portal exists and the wizard is no longer offered
@e2e tests/e2e/demo-data-setup-step.spec.ts (unit: tests/Unit/Controller/SetupControllerTest.php)

#### Scenario: The wizard resumes
- **WHEN** an administrator closes the wizard after the demo data choice and opens the app again
- **THEN** the wizard opens at the step after that choice
@e2e tests/e2e/demo-data-setup-step.spec.ts (unit: tests/Unit/Controller/SetupControllerTest.php)

### Requirement: The wizard offers the example sets and example sites the app ships

The setup status SHALL list every example set and example site the app ships as
dataset choices, after the app's own answers, a site's id prefixed `site:`.
Loading one SHALL install it, sets one at a time, and record the pick only after
it loaded. A fresh install SHALL load nothing.

#### Scenario: An admin installs the Zuiddrecht example site
@e2e exclude covered by tests/Unit/Controller/SetupControllerExampleDataTest.php::testInstallsAnExampleSite (phpunit)

- **GIVEN** OpenRegister is installed
- **WHEN** the admin loads the choice `site:zuiddrecht`
- **THEN** the site is installed and the step reports done

#### Scenario: OpenRegister is missing
@e2e exclude covered by tests/Unit/Controller/SetupControllerExampleDataTest.php::testASiteWithoutOpenRegisterRecordsNothing (phpunit)

- **GIVEN** OpenRegister is not installed
- **WHEN** the admin loads an example site
- **THEN** nothing is written and the pick is not recorded
