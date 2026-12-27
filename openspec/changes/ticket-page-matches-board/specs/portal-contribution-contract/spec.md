## ADDED Requirements

### Requirement: A record head may stand on a band and carry an overflow menu
The record head SHALL stand, with its trail, on a band as wide as the screen when the portal sets `--nldesign-website-record-head-band-background`, closed by a rule in `--nldesign-website-record-head-band-rule-color`. A head's `menu` SHALL draw an overflow button beside its buttons that opens the in-site links it names.

#### Scenario: Head
- **GIVEN** board conduction/PtTicket
- **WHEN** the signed-in ticket page is opened at 1440 px
- **THEN** the head sits on its own white band, and "Zet op opgelost" has the overflow (⋮) button beside it

### Requirement: A timeline block may stand in a card
A timeline block with `card: true` SHALL draw in a card with the detail card's tokens.

#### Scenario: Aside
- **GIVEN** the ticket page
- **WHEN** its aside is compared with the board
- **THEN** Tijdlijn sits in a card

### Requirement: A detail block may leave actions out
A detail block's `omitActions` SHALL name attached actions its card does not offer, because the page offers them elsewhere.

#### Scenario: Aside
- **GIVEN** the ticket page, whose reply stands in its own card
- **WHEN** its Details card is drawn
- **THEN** Details has no extra "Reageren" button
