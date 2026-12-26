## ADDED Requirements

### Requirement: A reload names and, on request, applies the portal's own settings

A reload of a shipped site SHALL bring the shipped portal settings to a portal object that still
holds what the install last wrote. A portal object staff edited, or one with no fingerprint, SHALL
be kept whole, and the answer SHALL name under `portal.differs` every declared setting, as a dotted
path, whose stored value differs from the shipped one before the reload, under `portal.applied` the
settings that took the shipped value, and under `portal.kept` the settings that still differ. The
settings an administrator names in `apply` SHALL take the shipped value. A field the shipped file
does not declare SHALL never be written. An object keyed by free text (tokens, page heads, the
words of one language) SHALL be one setting. The portal's own words (`texts`) SHALL merge per
language: the shipped words win and words only the stored portal has stay.

#### Scenario: An untouched portal takes the shipped settings
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** a portal installed from its shipped definition and not changed since
- **AND** a newer definition sets `closed` to true
- **WHEN** an administrator reloads the site
- **THEN** the portal is closed
- **AND** the answer lists the portal under `replaced` and names `closed` under `portal.applied`

#### Scenario: An edited portal is kept and its differences are named
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** a portal whose title staff changed after the install
- **WHEN** an administrator reloads a definition that also changes `headerSearch.label`
- **THEN** the portal keeps its title and its old search label
- **AND** the answer lists the portal under `edited` and names `title` and `headerSearch.label` under `portal.differs`

#### Scenario: The administrator takes named settings
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** an edited portal whose `closed` and `title` differ from the shipped file
- **WHEN** an administrator reloads with `{"apply": ["closed"]}`
- **THEN** `closed` takes the shipped value and the title stays
- **AND** the answer names `closed` under `portal.applied` and `title` under `portal.kept`

#### Scenario: An undeclared setting is never written
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **WHEN** an administrator reloads with `apply` naming a field the shipped file does not declare
- **THEN** that field keeps its stored value
- **AND** the answer names it under `portal.skipped`

#### Scenario: The portal's own words merge per language
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** a portal whose Dutch words hold a text the shipped file does not have
- **WHEN** an administrator reloads with `{"apply": ["texts"]}`
- **THEN** every shipped Dutch text takes the shipped words
- **AND** the text only the portal had stays

### Requirement: A reload never writes the portal's instance wiring

A reload SHALL never write the fields that tie a portal to its instance: `organisation`,
`bindsDefaultOrganisation`, `domains`, `clientLink`, and every part of `authentication` except its
presentation (`signInPage`, `modeLabels` and their `translations`). They SHALL not be named under
`portal.differs`, an `apply` that names one SHALL list it under `portal.skipped`, and a change the
instance made to them SHALL not count as an edit of the portal.

#### Scenario: An untouched portal keeps its domains and sign-in modes
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **GIVEN** a portal installed from its shipped definition whose domains and sign-in modes the instance set for itself
- **AND** a newer definition with other domains, other modes and a new sign-in page title
- **WHEN** an administrator reloads the site
- **THEN** the portal takes the new sign-in page title
- **AND** it keeps its own domains, organisation and sign-in modes

#### Scenario: Applying wiring by name changes nothing
@e2e exclude service logic, pinned by ExampleSiteInstallerTest and ExampleSitePortalReloaderTest; a live reload is checked by hand on the instance (task 3.1)
- **WHEN** an administrator reloads with `{"apply": ["domains", "authentication.modes", "authentication"]}`
- **THEN** the domains and modes keep their stored values and the sign-in presentation takes the shipped value
- **AND** the answer names `domains` and `authentication.modes` under `portal.skipped`

### Requirement: The administrator chooses per field which shipped settings to take

"Ontwerp opnieuw laden" on the portal's detail page SHALL, when a reload kept a portal whose
settings differ from the shipped file, list the differing fields with one checkbox each, none
ticked, and reload with `apply` set to the differing settings of the ticked fields only.

#### Scenario: The administrator ticks one field
@e2e exclude the dialog is pinned by tests/site-reload.spec.mjs; a live reload needs an installed shipped site, checked by hand on the instance (task 3.1)
- **GIVEN** a reload that names `closed`, `residentMenu.onlyDeclared` and `title` as kept
- **WHEN** the administrator ticks `residentMenu` and confirms
- **THEN** the page reloads with `{"apply": ["residentMenu.onlyDeclared"]}`
- **AND** `closed` and `title` keep their stored values

### Requirement: A reload updates the portal in place

A reload, in any mode, MUST write over the stored portal object in place: it MUST keep the stored object's id, uuid and slug, and it MUST NOT delete the portal or create it anew. Every portal account that resolved before the reload MUST still resolve after it. When the store does not take the write (for example a locked database), the reload MUST report it as an error (`portal.error`, `success: false`, HTTP 500), not as settings it kept.

#### Scenario: A replace keeps the portal's identity
- GIVEN a stored portal with id `p-1` and slug `demo`
- WHEN a reload replaces its settings with a declaration that names another slug
- THEN the portal is written to id `p-1` and keeps slug `demo`

#### Scenario: A storage error is an error
- GIVEN the store refuses the portal write
- WHEN a reload runs
- THEN `portal.error` names the failure, nothing is reported as applied, and the reload answers `success: false`

