## ADDED Requirements

### Requirement: A page head may name a list of one item in the singular

A `sizes` rule of a page head row MAY carry `asOne`, a placeholder name. When the
list holds exactly one item, the site SHALL fill `asOne` with the size instead of
`as`, and leave `as` unset, so the template alternative naming `asOne` fills.
A filled template SHALL keep up to four alternatives.

#### Scenario: An environment with one app
- **GIVEN** mijn-conduction's environment head counts `apps` of stackiq `clientEnvironments` as `appCount`, with `asOne` `appOne`, spelled
- **AND** the client's environment lists one app and runs Nextcloud 31.0.4
- **WHEN** the client opens the environment page in Dutch
- **THEN** the lede starts "Nextcloud 31.0.4 met één app van Conduction."

#### Scenario: An environment with two apps
- **GIVEN** the same head
- **AND** the client's environment lists two apps
- **WHEN** the client opens the environment page in Dutch
- **THEN** the lede starts "Nextcloud 31.0.4 met twee apps van Conduction."
