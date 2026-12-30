# site-chrome: delta for commonground-sign-in-board

## ADDED Requirements

### Requirement: The split sign-in's panel and card measures are set tokens

The split sign-in page SHALL read the panel's column width, margin and radius and the card's border width from the portal's set tokens (`--nldesign-website-signin-panel-width`, `-panel-margin`, `-panel-radius`, `-card-border-width`). A portal that sets none of them SHALL keep two equal columns, a square panel and a 1 px card border.

#### Scenario: commonground/PtSignIn

- GIVEN board commonground/PtSignIn
- WHEN the signed-out page of mijn-commonground is opened at 1440 px
- THEN the page and the panel lie on rgb(20, 52, 98), the panel is 568 px wide with a 24 px radius and a white 36 px heading, and the card has a 24 px radius and no border
- @e2e exclude covered by tests/signin-board-tokens.spec.mjs (node) for the tokens; the measured board comparison runs in the demo workflow

#### Scenario: A portal without the tokens keeps its sign-in

- GIVEN a portal that sets none of the four tokens
- WHEN its split sign-in is drawn
- THEN the columns are equal, the panel is square and the card keeps its 1 px border
- @e2e exclude covered by tests/signin-board-tokens.spec.mjs (node)
