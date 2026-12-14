## ADDED Requirements

### Requirement: The header may set a label over the portal's name

The header block MAY name an `eyebrow`, a small label over the portal's name, as one text or per
language. With `lockupWithoutRule` a lockup MUST set the name beside the logo without its rule. A
header that names no label MUST render as before.

#### Scenario: Mijn Conduction's lockup
@e2e exclude rendered by the node spec tests/header-utility-bar.spec.mjs; a live check is task 3
- **GIVEN** the header block of mijn-conduction with `lockup`, `lockupWithoutRule` and the label "Conduction"
- **WHEN** the header renders
- **THEN** "Conduction" stands small over "Mijn Conduction" beside the logo, with no rule

### Requirement: The sign-in page may be split into a brand panel and a card

With `authentication.signInPage.layout: "split"` and a panel holding at least one point, the
sign-in page MUST show the panel as the brand half of the page, before the ways in, and the ways in
on a card. The panel MAY carry a label, a lead, marks at its foot and a powered-by line, and
`tone: "accent"` MUST colour it with the set's accent. The ways in and how they sign in MUST NOT
change.

#### Scenario: Mijn Conduction's sign-in page
@e2e exclude rendered by the node spec tests/site-chrome.spec.mjs; a live check is task 3
- **GIVEN** mijn-conduction's sign-in page with `layout: "split"` and its panel
- **WHEN** a visitor opens the sign-in page
- **THEN** the panel with "Je omgeving, je tickets en je afspraken op één plek." fills one half and the e-mail form stands on a card in the other

#### Scenario: Without a panel the layout stays
@e2e exclude rendered by the node spec tests/site-chrome.spec.mjs
- **GIVEN** a sign-in page with `layout: "split"` and no panel
- **WHEN** it renders
- **THEN** it is the column of cards as before
