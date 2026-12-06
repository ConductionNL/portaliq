## ADDED Requirements

### Requirement: The own area may take the website's tile face, greeting line box and top spacing
The own area SHALL read the optional tokens `--nldesign-website-quick-tile-label-font-family`,
`--nldesign-website-account-greeting-line-height` and
`--nldesign-website-account-content-padding-block-start`. A token that is not set SHALL leave the own
area as it was.

#### Scenario: Mijn KVK draws its overview type after the board
- GIVEN the kvk token set with tile face Ciutadella, tile line height 24px, greeting line height 43.2px
  and content top padding 24px
- WHEN Fenna opens the overview at `/mijn` signed in
- THEN each tile title is Ciutadella 20/24, "Goedemorgen" has a 43.2 px line box and the date line
  starts 48 px under the header

#### Scenario: a theme without the tokens is unchanged
- GIVEN a theme that sets none of the three tokens
- WHEN a resident opens `/mijn`
- THEN the tiles, the greeting and the column's top edge are as before
