## ADDED Requirements

### Requirement: The outlined button of a toned note may have a height of its own
A note on the subtle ground SHALL draw its outlined buttons at
`--nldesign-website-block-button-outlined-height` when the set declares it, else at
`--nldesign-website-block-button-height`, else 44 px. Buttons on the inverse ground SHALL keep
`--nldesign-website-block-button-height`.

#### Scenario: Mijn KVK's "Nog geen account?" button is 44 px high
- GIVEN the kvk set declares the outlined height 44 px and the block button height 48 px
- WHEN a visitor opens the Mijn KVK start page
- THEN "Bedrijf inschrijven" is 44 px high and "Veelgestelde vragen" and "Bel of chat" are 48 px high

#### Scenario: a set without the token is unchanged
- GIVEN a set that declares neither height
- WHEN a page shows a subtle note with a button
- THEN the button is 44 px high, as before
