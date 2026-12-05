## ADDED Requirements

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
