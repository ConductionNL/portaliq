## ADDED Requirements

### Requirement: A set may round collection tiles apart from its cards

A collection drawn as tiles MUST take the radius of each tile from the token `--nldesign-website-collection-tile-border-radius`, and from the set's `--utrecht-border-radius-md` when the set names none.

#### Scenario: commonground/PtStart service tiles

- GIVEN board commonground/PtStart
- WHEN /apps/portaliq/site/mijn?portal=mijn-commonground is opened signed in at 1440 px
- THEN the six service tiles (Werkplek, Inloggen (SSO), Mail, Back-up, Testomgeving, Certificaat) have a 6 px radius inside their 12 px card

#### Scenario: A set without the token

- GIVEN a portal whose tokens do not name `--nldesign-website-collection-tile-border-radius`
- WHEN a collection is drawn as tiles
- THEN each tile keeps the set's medium radius

### Requirement: A set may draw status labels as pills

A status label MUST take its edge width, radius, text size and padding from the `--nl-data-badge-*` tokens of the portal, so a set can draw it as a pill.

#### Scenario: commonground/PtStart status pills

- GIVEN board commonground/PtStart
- WHEN the start page is opened signed in
- THEN the status labels "In behandeling" and "Betaald" are pills with 12 px text, a 12 px radius and no border, and "In behandeling" reads in the board's blue

### Requirement: A portal may set the NL Design System component tokens

The portal token filter MUST render a token of the `nl` family (`--nl-<component>-...`) like the other allowed families, with the same value checks.

#### Scenario: A data badge radius

- GIVEN a portal whose tokens set `--nl-data-badge-border-radius` to `12px`
- WHEN its token CSS is rendered
- THEN the `:root` block carries `--nl-data-badge-border-radius:12px`
