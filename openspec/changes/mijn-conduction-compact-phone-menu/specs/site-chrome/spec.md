## ADDED Requirements

### Requirement: A portal may draw the phone menu as an icon on the logo row

A portal whose `headerTools.compactMenu` is true MUST, on a screen narrower than 768px, draw the menu button as a 44px icon at the end of the logo row, after the languages, the bell and the person, instead of a Menu bar across the width under the logo. The button MUST keep its word as its accessible name. A portal without the flag, or with any value other than true, MUST keep the Menu bar.

#### Scenario: mijn-conduction on a phone
- GIVEN mijn-conduction sets `headerTools.compactMenu` to true, as board conduction/PtHomePhone draws its header
- WHEN a signed-in client opens the overview at 390px wide
- THEN the emblem, the name, the language button, the bell and the menu icon stand on one row, and nothing overflows the screen
- @e2e exclude covered by tests/header-tools-actions.spec.mjs (node: the flag, the class and the scoped phone grid) until the signed-in render at 390px

#### Scenario: A portal without the flag
- GIVEN a portal whose `headerTools` has no `compactMenu`, or a value other than true
- WHEN it is opened at 390px wide
- THEN its Menu bar runs across the width under the logo, as before
- @e2e exclude covered by tests/header-tools-actions.spec.mjs (node: mijn-commonground carries no flag, and the rule only matches the compact class)

#### Scenario: The flag passes only as true
- GIVEN a portal's `headerTools.compactMenu` is "yes"
- WHEN the site shell projects the portal for the page
- THEN the projected header tools carry no `compactMenu`
- @e2e exclude covered by PortalShellTest::testTheCompactMenuHoldsOnlyAsTrue (phpunit)
