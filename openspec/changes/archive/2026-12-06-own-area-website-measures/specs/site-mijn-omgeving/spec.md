## ADDED Requirements

### Requirement: The own area may take the website's content inset and button measures
The own area SHALL read the optional tokens `--nldesign-website-account-content-inset`,
`--nldesign-website-account-button-color`, `--nldesign-website-account-button-radius`,
`--nldesign-website-account-button-min-height` and `--nldesign-website-account-button-padding-inline`.
A token that is not set SHALL leave the own area as it was.

#### Scenario: Mijn KVK draws its content and buttons after the board
- GIVEN the kvk token set with an inset of 24px, button colour #aa418c, radius 0, min height 48px
- WHEN Fenna opens the overview at `/mijn` signed in
- THEN the greeting starts 24 px inside the header container, "Wijziging doorgeven" is a square
  #aa418c button 48 px high and "Uittreksel bestellen" is outlined in #aa418c

#### Scenario: a theme without the tokens is unchanged
- GIVEN a theme that sets none of the five tokens
- WHEN a resident opens `/mijn`
- THEN the content edge and the buttons are as before
