

### Requirement: A portal shows its set's logo or none, never another organisation's (REQ-NFL-001)

With a resolved set, the site SHALL draw the header and navbar logo from the set's logo file and
the footer logo from the set's light logo, else its logo file. When the set ships no logo file,
the site SHALL draw no logo, whatever image the set's token file declares for those roles. The
portal's own token overrides and its own logo SHALL still take precedence.

#### Scenario: A set whose token file carries another organisation's logo
- **GIVEN** a portal wearing `kvk`, which ships no logo file and declares the VNG mark as its header image
- **WHEN** a visitor opens the portal
- **THEN** the header shows no logo and the portal's name stands in its place

#### Scenario: A set with its own logo file
- **GIVEN** a portal wearing `zuiddrecht`
- **THEN** the header shows `zuiddrecht.svg` and the footer `zuiddrecht-dark.svg`

### Requirement: The site header draws the portal's own logo (REQ-PCMS-LOGO-001)

When the serving portal has a `logo` that resolves (a published media item, an http(s) address or a
root-relative path), the site SHALL draw it as the header and navbar logo, over the logo its token set
draws. A portal without a logo SHALL render exactly as before.

#### Scenario: Mijn KVK shows its own logo
- **GIVEN** the portal `mijn-kvk` with theme `kvk` and the KVK logo
- **WHEN** a visitor opens the start page
- **THEN** the header shows the KVK logo, not the logo the token set draws

#### Scenario: A portal without a logo is unchanged
- **GIVEN** the portal `zuiddrecht` without a logo
- **WHEN** a visitor opens a page
- **THEN** the head carries no portal logo style and the header shows the set's logo

### Requirement: The Mijn KVK example site carries the designed footer

The `mijn-kvk` example site SHALL write the footer of board kvk/PtFooter: a brand column with its line
and the button "Contact en openingstijden", the contact column with three lines, the menus "Snel naar" and
"Over deze website", and the demo line in the bottom band.

#### Scenario: A visitor reads the footer
- **WHEN** a visitor opens any page of `mijn-kvk`
- **THEN** the footer shows "Contact", "Snel naar" and "Over deze website" beside the brand column

### Requirement: A portal may name its own light logo for the footer

A portal MAY name `logoInverse` (a media item or an address); the site SHALL draw it as the footer's
logo on the dark band, after the set's light logo. An example site MAY name it as `logoInverseAsset`, a
path under the app's `img/`, which the installer turns into the address. Without it the footer SHALL keep
the set's light logo.

#### Scenario: The white KVK mark on the petrol footer
- **GIVEN** `mijn-kvk` names `logoInverseAsset: example-sites/kvk-logo-light.svg`
- **WHEN** a visitor opens any page
- **THEN** the footer's brand column shows the white KVK mark

#### Scenario: Column titles in the body face
- **GIVEN** a portal with the lockup header on a set naming `--nldesign-website-footer-heading-font-family` and `-font-size`
- **WHEN** a visitor opens any page
- **THEN** the footer's column titles ("Contact", "Snel naar") take that face and size, and the columns start `--nldesign-website-footer-padding-block-start` under the stripe


