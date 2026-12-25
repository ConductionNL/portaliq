## ADDED Requirements

### Requirement: The split sign-in may fill the page with its panel

A split sign-in panel MAY declare `layout: "fullBleed"`. The page SHALL then lay
the panel's ground over the whole sign-in, set the panel's words low on the
left and the form card on that ground at the right, and show the light logo
(`--nldesign-logo-inverse-url`) top left, named by the panel's `wordmark` when
it has one. A panel with `motif: "hex-wave"` SHALL draw the wave over the whole
page with its origin cell behind the logo. Any other value SHALL leave the
panel as one half of the page.

#### Scenario: Mijn Conduction signed out

- **GIVEN** mijn-conduction with `panel.layout: "fullBleed"` and `motif: "hex-wave"`
- **WHEN** a signed-out visitor opens the portal
- **THEN** the cobalt ground and the beating grid fill the page, the light logo stands top left and the form card stands on the ground at the right

#### Scenario: An unknown layout

- **GIVEN** a panel with `layout: "grid"`
- **WHEN** the page renders
- **THEN** the panel stays the brand half of the page

### Requirement: The sign-in may say how to get an account

`signInPage.accountHelp` MAY declare a `title`, a `text` and a `link` with
`text`, `label` and `href`, per language under `translations`. The page SHALL
show the block under the form when it has a title, and SHALL leave out a link
without a label or with an address that cannot be followed.

#### Scenario: Nog geen account

- **GIVEN** mijn-conduction's account help "Nog geen account?" with a link "Neem contact met ons op" to https://www.conduction.nl/contact/
- **WHEN** a signed-out visitor reads the sign-in
- **THEN** the block stands under the form with its text and the link

#### Scenario: A link that cannot be followed

@e2e exclude a server-side projection rule, covered by PortalSignInTextTest::testAccountHelpReachesThePage

- **GIVEN** account help whose link points at `javascript:alert(1)`
- **WHEN** the page is projected
- **THEN** the block keeps its title and text and has no link

### Requirement: The sign-in panel may show the portal's light logo

`signInPage.panel.logo` MAY be `inverse`. The panel SHALL then show the
portal's light logo (its `logoInverse`, else the set's light logo) over its
words, named for screen readers by `panel.wordmark`. Any other value SHALL be
dropped. A portal whose shipped site names `logoInverseAsset` SHALL get that
file as its light logo, so the same logo also stands on its dark footer band.

#### Scenario: mijn-commonground shows its light logo

- **GIVEN** mijn-commonground's panel with `logo: "inverse"`, `wordmark: "Common Ground"` and `logoInverseAsset` `example-sites/commonground-logo-light.svg`
- **WHEN** a signed-out visitor reads the sign-in
- **THEN** the white Common Ground logo stands at the top of the yellow panel, as board commonground/PtSignIn draws it
