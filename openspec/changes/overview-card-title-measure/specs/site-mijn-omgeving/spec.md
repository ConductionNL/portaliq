## ADDED Requirements

### Requirement: The overview's card titles may take the website's title measure
The declared overview's two columns SHALL read the optional tokens
`--nldesign-website-overview-card-title-font-size` and `--nldesign-website-overview-card-title-line-height`
on every card title. A token that is not set SHALL leave each title at the heading measure it takes today.

#### Scenario: Mijn commonground.nu draws its card titles after the board
- GIVEN mijn-commonground's tokens with card titles at 20px / 24px
- WHEN Sanne opens the overview at `/mijn` signed in
- THEN "Gezondheid van je omgeving", "Opslag en gebruikers", "Open tickets", "Apps" and "Contract en
  facturen" are all 20px

#### Scenario: A theme without the card title tokens is unchanged
- GIVEN a theme that sets neither token
- WHEN a resident opens the overview
- THEN a heading-2 card title keeps the heading-2 measure and a heading-3 card title the heading-3 measure

### Requirement: The greeting's size and its eyebrow colour may come from the website
Every greeting SHALL read `--nldesign-website-account-greeting-font-size`, not only a band greeting, and the
greeting's eyebrow SHALL read `--nldesign-website-account-greeting-eyebrow-color`. Unset, the greeting keeps
the heading-1 size and the eyebrow the muted colour of the date line.

#### Scenario: Mijn commonground.nu draws its greeting after the board
- GIVEN mijn-commonground's tokens with the greeting at 32px and the eyebrow at 12px, 800, capitals, #006b99
- WHEN Sanne opens the overview at `/mijn` signed in
- THEN "Goedemorgen, Sanne" is 32px and "OVERZICHT" stands over it in #006b99
