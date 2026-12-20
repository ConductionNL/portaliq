## ADDED Requirements

### Requirement: A reload names and, on request, applies the portal's own settings

A reload of a shipped site SHALL bring the shipped portal settings to a portal object that still
holds what the install last wrote. A portal object staff edited, or one with no fingerprint, SHALL
be kept whole, and the answer SHALL name under `portal.differs` every declared setting, as a dotted
path, whose stored value differs from the shipped one. The settings an administrator names in
`apply` SHALL take the shipped value. A field the shipped file does not declare SHALL never be
written.

#### Scenario: An untouched portal takes the shipped settings
- **GIVEN** a portal installed from its shipped definition and not changed since
- **AND** a newer definition sets `closed` to true
- **WHEN** an administrator reloads the site
- **THEN** the portal is closed
- **AND** the answer lists the portal under `replaced`

#### Scenario: An edited portal is kept and its differences are named
- **GIVEN** a portal whose title staff changed after the install
- **WHEN** an administrator reloads a definition that also changes `headerSearch.label`
- **THEN** the portal keeps its title and its old search label
- **AND** the answer lists the portal under `edited` and names `title` and `headerSearch.label` under `portal.differs`

#### Scenario: The administrator takes named settings
- **GIVEN** an edited portal whose `closed` and `title` differ from the shipped file
- **WHEN** an administrator reloads with `{"apply": ["closed"]}`
- **THEN** `closed` takes the shipped value and the title stays
- **AND** the answer names `closed` under `portal.applied` and `title` under `portal.differs`

#### Scenario: An undeclared setting is never written
- **WHEN** an administrator reloads with `apply` naming a field the shipped file does not declare
- **THEN** that field keeps its stored value
- **AND** the answer names it under `portal.skipped`
