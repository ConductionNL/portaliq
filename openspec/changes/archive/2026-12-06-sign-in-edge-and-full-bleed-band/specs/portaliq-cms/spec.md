## ADDED Requirements

### Requirement: The sign-in page may keep its own edge
The site SHALL read the sign-in page's inline room and top room inside the own area from `--nldesign-website-account-signin-inset` and `--nldesign-website-account-signin-padding-block-start`, each falling back to the signed-in content's token.

#### Scenario: Mijn KVK's sign-in page on the header column
- GIVEN the kvk set with the signed-in content inset 24 and the sign-in inset 0 and top room 0
- WHEN a visitor opens /mijn without a session
- THEN the title "Inloggen bij Mijn KVK" starts at x 114 on a 1440px screen
- AND Fenna's overview, once she is signed in, still starts at x 138

#### Scenario: A set without the tokens
- GIVEN a set that names neither token
- WHEN a visitor opens the sign-in page
- THEN it keeps the signed-in content's room, as before

### Requirement: A set may draw a band edge to edge
Where a set declares `--nldesign-website-band-full-bleed: on`, rows on a band SHALL draw the band as wide as the page, its rows on the page column. Otherwise the band SHALL keep the page column and paint its ground to the viewport edge as before.

#### Scenario: The Mijn KVK start page
- GIVEN mijn-kvk's start page with its first rows on the primary-light band and the kvk set opting in
- WHEN a visitor opens it on a 1440px screen
- THEN the band is 1440 wide with no shadow and its title starts at x 114

#### Scenario: Another set
- GIVEN a set without the option
- WHEN a visitor opens a page with rows on a band
- THEN the band is the page column wide and its ground reaches the edge by its shadow
