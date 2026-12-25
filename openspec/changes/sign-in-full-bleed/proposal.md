# Sign-in full bleed

## Why

Ruben, 20 Dec 2026, on the live closed sign-in of mijn.conduction.nl: "lets
redesign it to follow the normal conduction login page (with logo etc) but
keep the client focused text. We should also explain how to obtain an account
if you don't have one already." Board conduction/PtSignIn was redrawn on the
layout of conduction/SignInAnimated (design-system#1582): the hex wave fills
the whole page, the light logo sits top left, the client's welcome low on the
left, the form card on the ground at the right, and a "Nog geen account?"
block under the button. commonground/PtSignIn got the same block in its own
style.

## What changes

- The split sign-in panel MAY carry `layout: "fullBleed"` (and `wordmark`,
  the name the logo reads for a screen reader). The panel's ground then fills
  the sign-in, the hex wave (panel `motif: "hex-wave"`) draws over the whole
  page from the cell behind the logo, and the set's light logo
  (`--nldesign-logo-inverse-url`: the portal's `logoInverse`, else the theme
  set's light logo) stands top left. The languages and legal links of a closed
  portal stand on the same ground.
- `signInPage.accountHelp` MAY carry `title`, `text` and `link`
  (`text`, `label`, `href`), per language under `translations`. The page
  shows it under the form; without a title it shows nothing, a link that
  cannot be followed is left out.
- `PortalSignInText` keeps the new fields; the register schema documents them.
- mijn-conduction takes the full-bleed layout, the board's words and its
  account help; mijn-commonground takes its account help.

## Not in this change

These are portal-level settings (`authentication.signInPage`): an installed
portal gets them from a reload only once the reload applies portal-level
settings (example-site-reload, portaliq#4786), or by a PUT of the portal.
