## ADDED Requirements

### Requirement: The overview's closing row may take the website's title sizes and spacing
The own area's closing row SHALL read the optional tokens
`--nldesign-website-account-check-title-font-size`, `--nldesign-website-account-check-title-line-height`,
`--nldesign-website-account-aside-title-font-size`, `--nldesign-website-account-aside-title-line-height`,
`--nldesign-website-account-aside-gap`, `--nldesign-website-account-check-intro-gap` and
`--nldesign-website-account-aside-tint-border-width`. A token that is not set SHALL leave the row as it was.

#### Scenario: Mijn KVK draws its closing row after the board
- GIVEN the kvk token set with check title 22px/26.4px, side titles 20px/24px, side gap 10px, intro gap
  16px and tint edge 1px
- WHEN Fenna opens the overview at `/mijn` signed in
- THEN "Klopt je inschrijving nog?" is 22/26.4, "Je organisatie", "Zo herken je KVK" and "Hulp nodig?"
  are 20/24, and "Zo herken je KVK" has a 1px edge in its tint

#### Scenario: a theme without the tokens is unchanged
- GIVEN a theme that sets none of the tokens
- WHEN a resident opens `/mijn`
- THEN the closing row's titles, spacing and tinted blocks are as before
