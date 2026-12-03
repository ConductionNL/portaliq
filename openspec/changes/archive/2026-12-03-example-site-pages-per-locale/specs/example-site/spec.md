## ADDED Requirements

### Requirement: An example site may ship a page route in more than one locale

The installer SHALL tell a page apart by its route and, when the page names a locale that is not
the first of its portal's `locales`, by that locale as well. A page without a locale or in the
first locale SHALL be keyed by its route alone, so an example site installed before matches on a
rerun and on remove.

#### Scenario: The same route in Dutch and English
- **GIVEN** a site whose portal names locales `nl`, `en` and pages `/contact` in `nl` and `/contact` in `en`
- **WHEN** the administrator installs it
- **THEN** both pages are created
- **AND** a rerun creates neither again

#### Scenario: A site installed before
- **GIVEN** an installed site whose pages all carry the portal's first locale
- **WHEN** the administrator reruns the install
- **THEN** every page is kept and none is created
