## ADDED Requirements

### Requirement: A sign-in card may list the portal's own ways in

The `nlSignIn` block in `card` display SHALL accept `listWays`, an ordered list of kinds of way
in. When it names at least one kind the portal offers and the visitor holds no session, the card
SHALL list those ways in that order instead of its one button: the `email-link` way as its form,
every other way as a link with its label, its hint and a DEMO mark on a demo way, with an "of"
line between two ways. It SHALL list only ways the host hands down, and only those whose address
(for the e-mail link: the portal API path) is a path inside the site. With an empty list, or a
session, the card SHALL keep its one button.

#### Scenario: The e-mail link and the demo client
- **GIVEN** a portal offering `email-link` and `nextcloud` with one example resident, Wilma Brands
- **AND** a card with `listWays` `["email-link", "example-resident"]`
- **WHEN** a visitor without a session opens the page
- **THEN** the card shows the e-mail form "Stuur mij een inloglink", an "of" line and "Inloggen als Wilma Brands" with a DEMO mark
- **AND** it does not list "Inloggen met je account"

#### Scenario: A kind the portal does not offer
- **GIVEN** a portal offering only `digid`
- **WHEN** a card lists `["email-link"]`
- **THEN** it lists nothing and shows its one button

#### Scenario: Signed in
- **WHEN** a visitor with a session opens the page
- **THEN** the card shows one button to their own area
