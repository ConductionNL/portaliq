## ADDED Requirements

### Requirement: A portal may hold the account menu in its phone menu

A portal whose `headerTools.phoneMenuHoldsAccount` is true MUST, on a screen narrower than 768px, show one menu when the menu button is opened. The menu MUST hold, in this order: every nav menu with its items listed under its title; the signed-in person's initials, name and email address; the person's organisations, when there is more than one, with the active one checked; then the account menu's entries and sign-out. The separate account button MUST NOT show at that width. Every line MUST come from the nav configuration, the session or the account menu's entries, and a line whose data is missing (no email address, one organisation) MUST be left out rather than filled in. A portal without the flag, or with any value other than true, MUST keep the menu button and the account button as before. Wider screens MUST be unchanged.

#### Scenario: mijn-conduction on a phone
- GIVEN mijn-conduction sets `headerTools.phoneMenuHoldsAccount` to true, as board conduction/PtChromePhone draws its menu
- WHEN a signed-in client opens the menu at 390px wide
- THEN it shows Overzicht, Tickets with Mijn tickets, Ticket aanmaken and App of omgeving aanvragen under it, Documenten, Berichten and Omgeving, then the person with their email address, then Account, Team and Uitloggen, and nothing overflows the screen

#### Scenario: A person in two organisations
- GIVEN a signed-in client who reads for two organisations
- WHEN they open the phone menu of a portal with the flag
- THEN both organisations are listed under "Organisatie" between the person and Account, the active one checked, and choosing the other switches to it

#### Scenario: A session without an email address
- GIVEN a signed-in session that carries no email address
- WHEN the phone menu is opened
- THEN the person line shows initials and name only

#### Scenario: A portal without the flag
- GIVEN a portal whose `headerTools` has no `phoneMenuHoldsAccount`, or a value other than true
- WHEN it is opened at 390px wide
- THEN the menu button opens the nav only and the account button opens the account menu, as before

#### Scenario: The flag passes only as true
- GIVEN a portal's `headerTools.phoneMenuHoldsAccount` is "yes"
- WHEN the site shell projects the portal for the page
- THEN the projected header tools carry no `phoneMenuHoldsAccount`
