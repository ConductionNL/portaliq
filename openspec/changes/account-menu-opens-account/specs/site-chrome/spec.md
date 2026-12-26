## ADDED Requirements

### Requirement: A portal may name the route of the account menu's first entry

With the account menu on, a portal MAY declare `headerTools.accountEntryRoute`, a route starting with "/". The first entry of the account menu then opens that route instead of the own area. Without it, or with a value that is not a route, the entry opens the own area as before.

#### Scenario: Account opens the account page
- GIVEN mijn-conduction with a signed-in client
- WHEN the client opens the account menu and chooses "Account"
- THEN the account page (/account, board conduction/PtAccount) opens, and "Team" below it still opens /team

#### Scenario: The account page is reachable without the team page
- GIVEN the same portal
- WHEN `tests/example-site.spec.mjs` checks that every page is linked
- THEN /account counts as linked through the account menu, so the team page's rail no longer needs its "Je account" link
