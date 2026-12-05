## ADDED Requirements

### Requirement: The utility bar may carry the tools without a line

A `brandHeader` block with `utilityTools: true` on a designed header SHALL draw the utility bar with
the languages and the way in even when it names no line, and the masthead SHALL then not repeat
them. With `otherLanguagesOnly: true` the bar SHALL name only the languages the page is not in. With
`languageIcon: true` each language SHALL carry a small globe before its name, hidden from screen
readers.
Without these props the bar SHALL show only for a block that names a line, as before.

#### Scenario: The Mijn KVK header for a visitor
- **GIVEN** the `mijn-kvk` portal in Dutch and English with `utilityTools` and `otherLanguagesOnly`
- **WHEN** a visitor opens the start page
- **THEN** the grey bar above the logo shows "English" and "Inloggen", and the logo row shows neither

#### Scenario: The other language with its globe
- **GIVEN** the `mijn-kvk` header block with `languageIcon: true`
- **WHEN** a visitor opens a Dutch page
- **THEN** "English" in the grey bar has a globe before it, and a screen reader reads only "English"

### Requirement: The brand stripe may run along the top of the header

A `brandHeader` block with `stripePlacement: top` SHALL draw the set's brand stripe above the whole
header and none under the menu bar, which SHALL close with a hairline in the border colour. Without
it the stripe SHALL hang under the menu bar as before.

#### Scenario: The stripe at the top
- **GIVEN** a portal on a set with a 6px brand stripe and `stripePlacement: top`
- **WHEN** a visitor opens any page
- **THEN** the stripe is the first 6px of the page and the menu bar ends in a 1px line

### Requirement: The header may set the portal's name as a lockup

A `brandHeader` block with `lockup: true` SHALL draw the logo, a thin vertical rule and the portal's
name as a label in the text colour, not in capitals, centred on one line. Without it the name SHALL
render as before.

#### Scenario: Mijn KVK beside the logo
- **GIVEN** the `mijn-kvk` portal with `lockup`
- **WHEN** a visitor opens the start page
- **THEN** "Mijn KVK" stands after a thin rule beside the logo, in sentence case and smaller than the logo

#### Scenario: Only the other language, still shown
- **GIVEN** a portal with the locales `nl` and `en` and `otherLanguagesOnly`
- **WHEN** a visitor opens a Dutch page
- **THEN** the utility bar shows one link, "English", and no "Nederlands"
