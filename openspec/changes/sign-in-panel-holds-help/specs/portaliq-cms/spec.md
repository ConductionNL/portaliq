## ADDED Requirements

### Requirement: A split sign-in panel may hold the explaining text

A split sign-in panel that writes `holds: "help"` SHALL keep the form card as
plain as the full-bleed layout does: with exactly one way in, the card SHALL
show only the page's eyebrow, title and intro, the way's fields and its
button. The way's card title and line and the account help SHALL then stand
in the panel, under the points, in that order. With more than one way in each
way SHALL keep its card title. On a narrow screen the panel SHALL stand under
the form. In every split layout the form card SHALL end just under its last
block, without a fixed height.

#### Scenario: Mijn commonground.nu signed out

- **GIVEN** mijn-commonground with `panel.holds: "help"`, one way in titled "Met je e-mailadres" and account help "Nog geen account?"
- **WHEN** a signed-out visitor opens the portal at 1440x900
- **THEN** the card shows PLATFORM.COMMONGROUND.NU, "Inloggen op Mijn commonground.nu", "Voor gebruikers van DAWO.", e-mail, password with "Wachtwoord vergeten?" and Inloggen, the card ends just under Inloggen, and "Met je e-mailadres" and "Nog geen account?" stand in the yellow panel under the three points

#### Scenario: Two ways in

@e2e exclude no shipped portal holds its help with two ways in, covered by tests/sign-in-panel-holds-help.spec.mjs

- **GIVEN** a split panel with `holds: "help"` and two ways in
- **WHEN** the page renders
- **THEN** each way keeps its card title in the card
