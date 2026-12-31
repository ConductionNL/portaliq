## MODIFIED Requirements

### Requirement: A Nextcloud user without portal access gets a page, not JSON (REQ-PIS-OBJ-007)

When a browser signs in through the `nextcloud` way in and the user has no account on that portal,
Portaliq SHALL show the portal's own sign-in page with the sentence "Je account heeft nog geen
toegang tot dit portaal. Vraag je contactpersoon bij {organisation} om toegang." ("Your account has
no access to this portal yet. Ask your contact at {organisation} for access."), naming the portal's
organisation. The sentence SHALL be an NL Design System alert (`utrecht-alert`, warning, with
`role="alert"`) at the top of the main content, under the header, and SHALL NOT be rendered inside
the header. A failed sign-in message SHALL use the same alert in the same place. A portal that
addresses residents with "u" SHALL word the sentence through its own `texts`. A request that asks
for JSON SHALL keep the `no_portal_account` answer.

#### Scenario: The no-access message is an alert above the main content
- **GIVEN** a signed-in account without access to the portal, on a portal site
- **WHEN** the page renders
- **THEN** the message is an alert at the top of the main content with `role="alert"`
- **AND** nothing of it is rendered inside the header

#### Scenario: A failed sign-in uses the same alert
- **GIVEN** a failed sign-in
- **WHEN** the message is shown
- **THEN** it uses the same alert in the same place

#### Scenario: The site's form of address
- **GIVEN** the zuiddrecht site, which addresses residents with "u"
- **WHEN** the message shows
- **THEN** it reads "Uw account heeft nog geen toegang tot dit portaal. Vraag uw contactpersoon bij Gemeente Zuiddrecht om toegang."

#### Scenario: Phone width
- **GIVEN** the same page at 390 px wide
- **THEN** the alert wraps inside the content column and nothing overflows
- @e2e exclude the alert wraps by `overflow-wrap` and a full-width block; covered by the source check in tests/no-portal-access.spec.mjs
