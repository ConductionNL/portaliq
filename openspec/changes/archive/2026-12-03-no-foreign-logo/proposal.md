# Proposal: no-foreign-logo

## Why

The ministry portal restyled to kvk showed the VNG logo, and so did mijn-kvk (KMC's note,
coordinator 05:26Z). The theme app's public bridge maps the site's header, navbar and footer logo
roles onto the set's logo file. 46 converted token sets load after the bridge and redeclare those
roles with an inline image, and in every set that carries one it is the same VNG mark. The
resolver's rule, "no logo rather than another brand's mark", was bypassed.

## What changes

- With a resolved set, the site head restates the three roles from `--nldesign-logo-url` and
  `--nldesign-logo-inverse-url`, or `none`, after the set's stylesheets and before the portal's
  own tokens and logo, which still win.
- A set that ships a logo file shows it as before. A set that ships none shows no logo instead of
  VNG's.

## Out of scope

- A logo file for the `kvk` set in the theme app (`img/logos/kvk.svg`). Once it ships, a portal
  wearing kvk shows it through this rule.
