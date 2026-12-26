## ADDED Requirements

### Requirement: An administrator reloads a shipped site without losing edits

An administrator SHALL be able to load a portal's shipped site definition again over HTTP, through
the same installer as `occ portaliq:example-site:install`. An object that still holds what the
install last wrote SHALL take its new declaration. An object staff changed since SHALL be kept and
named in the answer. An object installed before the install kept fingerprints SHALL be kept and
named, unless the administrator confirms that such objects may be replaced.

#### Scenario: An untouched page takes the new definition
- **GIVEN** a portal installed from its shipped definition
- **AND** a newer definition changes the title of a page nobody edited
- **WHEN** an administrator posts `/api/sites/{portal}/reload`
- **THEN** the page has the new title
- **AND** the answer lists the page under `replaced`
- @e2e exclude covered by ExampleSiteInstallerTest::testAReloadReplacesUntouchedObjectsAndKeepsEditedOnes (phpunit)

#### Scenario: An edited page is kept
- **GIVEN** a page staff retitled in the editor after the install
- **WHEN** an administrator reloads the site
- **THEN** the page keeps the title staff gave it
- **AND** the answer lists the page under `edited`
- @e2e exclude covered by ExampleSiteInstallerTest::testAReloadReplacesUntouchedObjectsAndKeepsEditedOnes (phpunit)

#### Scenario: A site installed before fingerprints asks for confirmation
- **GIVEN** a portal installed before the install kept fingerprints
- **WHEN** an administrator reloads the site
- **THEN** no existing object changes and the answer lists them under `unrecorded`
- **WHEN** the administrator reloads with `unrecorded=replace`
- **THEN** every declared object takes its new declaration
- @e2e exclude covered by ExampleSiteInstallerTest::testAnUnrecordedSiteIsReplacedOnlyWhenConfirmed (phpunit)
