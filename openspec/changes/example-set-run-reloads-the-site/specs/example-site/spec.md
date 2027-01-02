## ADDED Requirements

### Requirement: A new example set run reloads the shipped site

When the example set installs the shipped site again, the seed hook SHALL reload it instead of only adding what is missing: objects that still hold what the install last wrote take the shipped version, and objects an editor changed are kept. Objects with no fingerprint SHALL be kept unless the seed's options set `replaceUnrecorded` to `true`.

#### Scenario: A run bump updates an existing site
- **GIVEN** a portal where the shipped site was installed and whose example set raises `run`
- **WHEN** OpenRegister's example-set job installs the set again
- **THEN** the seed hook installs with a reload mode, so shipped objects the operator never edited take the shipped version and new shipped objects appear
- @e2e exclude covered by tests/Unit/Service/ExampleSite/ExampleSiteSeedHookTest.php; the reload itself is covered by the existing reload tests, and a browser run needs a tenant that holds an older site

#### Scenario: Edits are kept
- **GIVEN** a shipped object an editor changed after the install
- **WHEN** the set is installed again
- **THEN** that object is kept and listed as edited in the installer's report
- @e2e exclude covered by the installer's reload tests in tests/Unit/Service/ExampleSite/ExampleSiteInstallerTest.php; the seed hook only chooses the mode

#### Scenario: A site from before fingerprints
- **GIVEN** objects without a fingerprint and a seed whose options set `replaceUnrecorded` to `true`
- **WHEN** the set is installed again
- **THEN** the hook installs with a mode that replaces those objects, and without the option it keeps and lists them
- @e2e exclude covered by tests/Unit/Service/ExampleSite/ExampleSiteSeedHookTest.php (the mode the hook hands the installer)
