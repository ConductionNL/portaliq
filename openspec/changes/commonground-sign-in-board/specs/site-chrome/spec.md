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

### Requirement: The split sign-in may stand in a centred band
The split sign-in SHALL read its grid columns, gap, inline and block padding, a ground image and the panel's padding from the set tokens `--nldesign-website-signin-columns`, `-gap`, `-padding-inline`, `-padding-block`, `-ground-image` and `-panel-padding`. A portal that sets none of them SHALL keep today's layout.

#### Scenario: commonground/PtSignIn band
- **GIVEN** board commonground/PtSignIn
- **WHEN** /apps/portaliq/site/mijn?portal=mijn-commonground is opened signed out at 1440 px
- **THEN** the sign-in stands on a band whose left half is yellow (#f6ad00) and right half blue (#00a1e5), the dark blue panel (48 px padding, 24 px radius) and the 440 px card sit side by side in a 1040 px column with a 32 px gap
- @e2e exclude covered by tests/signin-board-tokens.spec.mjs 'mijn-commonground draws commonground/PtSignIn' (node) for the tokens; rendered and measured with compdiff on a live stack in PR #6026

#### Scenario: a set without the band tokens
- **GIVEN** a portal whose tokens name none of the band tokens
- **WHEN** its split sign-in is drawn
- **THEN** the panel and the form share the page as before, with no ground image
- @e2e exclude covered by tests/signin-board-tokens.spec.mjs 'the split sign-in keeps today\'s values when no token is set' (node)

### Requirement: The sign-in card's title is the page heading
On the split sign-in the card's title SHALL be the page's only `h1`; the panel's title SHALL be an `h2` drawn at the set's panel title size, so a set can make it look like the board's large white title without it becoming the page heading (decided by Ruben on 31 Dec 2026 for board commonground/PtSignIn, which draws the panel title as the `h1`).

#### Scenario: commonground/PtSignIn headings
- **GIVEN** the sign-in of mijn-commonground signed out
- **WHEN** a screen reader lists the headings
- **THEN** "Inloggen op Mijn commonground.nu" is the one heading of level 1 and "Mijn commonground.nu" in the panel is a heading of level 2, drawn at 36 px in white
- @e2e exclude covered by tests/signin-board-tokens.spec.mjs 'the card title is the page heading and the panel title an h2 drawn as the board' (node); measured live in PR #6026
