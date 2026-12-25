## ADDED Requirements

### Requirement: A full-bleed sign-in keeps its card as plain as the workplace login

In the full-bleed layout (`panel.layout: "fullBleed"`) with exactly one way in,
the form card SHALL show only the page's eyebrow, title and intro, the way's
fields and its button, without the way's own card title or line. In that
layout the account help SHALL stand in the panel's left column, under the
points, in the panel's type colour, and SHALL NOT stand in the form card. With
more than one way in each way SHALL keep its card title. Outside the
full-bleed layout the card and the account help SHALL stay as before.

#### Scenario: Mijn Conduction signed out

- **GIVEN** mijn-conduction with `panel.layout: "fullBleed"`, one way in titled "Met je e-mailadres" and account help "Nog geen account?"
- **WHEN** a signed-out visitor opens the portal
- **THEN** the card shows INLOGGEN, "Log in op Mijn Conduction", "Voor klanten van Conduction.", e-mail, password with "Wachtwoord vergeten?" and Inloggen, and "Nog geen account?" stands in the left column

#### Scenario: Two ways in

@e2e exclude no shipped portal has a full-bleed sign-in with two ways in, covered by tests/sign-in-workplace-card.spec.mjs

- **GIVEN** a full-bleed sign-in with an e-mail way and an organisation way
- **WHEN** the page renders
- **THEN** each way keeps its card title

#### Scenario: A half panel

@e2e exclude mijn-commonground now holds its help in the panel (change sign-in-panel-holds-help), so no shipped portal has a half panel with the help under the form; covered by tests/sign-in-workplace-card.spec.mjs

- **GIVEN** a split sign-in without `layout: "fullBleed"` and account help
- **WHEN** the page renders
- **THEN** the account help stands under the form and the way keeps its card title
