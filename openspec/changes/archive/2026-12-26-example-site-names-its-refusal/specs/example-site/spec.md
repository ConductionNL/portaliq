## ADDED Requirements

### Requirement: An install that creates nothing must say why

When OpenRegister refuses a read or a write during `occ portaliq:example-site:install`, the
command SHALL print the first refusal, naming the call, the schema and OpenRegister's reason,
and SHALL exit non-zero. It SHALL NOT report an incomplete site with counts alone.

#### Scenario: A schema missing from the register is named
- **GIVEN** the portaliq register on the instance lacks the `menu` schema
- **WHEN** an administrator installs `mijn-conduction`
- **THEN** the output holds `OpenRegister refused: read menu: the schema is not in the portaliq register here`
- **AND** the command exits 2
- @e2e exclude covered by ExampleSiteStoreTest::testTheFirstRefusalIsKeptWithItsReason and ExampleSiteCommandsTest::testInstallExitsTwoWhenSomethingDidNotArrive (phpunit)

#### Scenario: A refused write keeps OpenRegister's reason
- **GIVEN** OpenRegister refuses to save the portal with a validation error
- **WHEN** an administrator installs the site
- **THEN** the output names `create portal` and the validation error
- @e2e exclude covered by ExampleSiteStoreTest::testTheFirstRefusalIsKeptWithItsReason (phpunit)

#### Scenario: Every shipped site installs whole on a fresh register
- **GIVEN** a fresh instance with an empty portaliq register
- **WHEN** an administrator installs any shipped site
- **THEN** every declared object is created and found afterwards, and no refusal is reported
- @e2e exclude covered by ExampleSiteInstallerTest::testEveryShippedSiteInstallsWholeOnAFreshInstance (phpunit)
