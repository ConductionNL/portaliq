## ADDED Requirements

### Requirement: An example portal may bind the instance's default organisation (REQ-EXS-BIND-001)

An example site's portal declaration MAY say `bindsDefaultOrganisation: true`. The install SHALL then
write the slug of the instance's default organisation as the new portal's `organisation`, and SHALL keep
the declared `organisation` when no default organisation resolves. The key itself SHALL NOT be written.

#### Scenario: The portal takes the default organisation
- **GIVEN** an instance whose only organisation is `default-organisation`
- **WHEN** an administrator installs `mijn-kvk`
- **THEN** the portal `mijn-kvk` has organisation `default-organisation`, and a clerk's account for an organisation is made (no 503)

#### Scenario: Without a default organisation the declaration stays
- **GIVEN** OpenRegister cannot name a default organisation
- **WHEN** the site is installed
- **THEN** the portal keeps the declared organisation and a warning names why

### Requirement: An example portal may name a logo the app ships (REQ-EXS-BIND-002)

An example site's portal declaration MAY name `logoAsset`, a path under this app's `img/`. When the
portal declares no `logo`, the install SHALL write that image's address on this instance as `logo`. A
path with `..` or an image the app does not ship SHALL write no logo.

#### Scenario: The KVK portal carries the KVK logo
- **WHEN** `mijn-kvk` is installed
- **THEN** its `logo` is the address of `img/example-sites/kvk-logo.svg`
