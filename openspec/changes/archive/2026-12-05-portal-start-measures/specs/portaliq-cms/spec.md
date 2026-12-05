## ADDED Requirements

### Requirement: A set may size the start page's headings and colour its sign-in button

The site SHALL draw an `nlHeading` at level 1 at `--nldesign-website-heading-1-font-size`, the tiles
look's heading at `--nldesign-website-heading-2-font-size`, a list of checks in
`--nldesign-website-color-text` and the outline sign-in card's primary button in
`--nldesign-website-signin-button-color`, each only when the set names the token.

#### Scenario: KVK's start page
- **GIVEN** the `mijn-kvk` portal on the kvk set
- **WHEN** a visitor opens the start page
- **THEN** "Inloggen bij Mijn KVK" is 44px, each task name 20px and the "Inloggen" button purple

#### Scenario: A set without the tokens
- **GIVEN** a portal on a set that names none of these tokens
- **WHEN** a visitor opens its start page
- **THEN** the headings, the list and the button look as before
