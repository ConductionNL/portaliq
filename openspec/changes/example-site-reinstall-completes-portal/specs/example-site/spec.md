## ADDED Requirements

### Requirement: A reinstall completes the portal the site installed

When the instance already holds the portal an example site installed, a reinstall SHALL add every
declared portal key the stored portal does not hold, such as a `logoAsset` logo added later. It
SHALL NOT change a key the stored portal holds. A portal that was there before the site's first
install SHALL NOT be changed.

#### Scenario: A reinstall brings a logo added later
- **GIVEN** `mijn-conduction` was installed before its declaration named `logoAsset`
- **WHEN** an administrator installs `mijn-conduction` again
- **THEN** its portal's `logo` is the address of `img/example-sites/conduction-emblem.svg`
- **AND** a portal title the administrator changed stays as they set it

#### Scenario: A portal that was there before is left alone
- **GIVEN** a portal `zuiddrecht` that the site did not install
- **WHEN** an administrator installs `zuiddrecht`
- **THEN** that portal is not changed
- @e2e exclude covered by ExampleSiteInstallerTest::testAPortalThatWasThereBeforeIsKept (phpunit)
