# Sign-in workplace card

## Why

Ruben, 21 Dec 2026, comparing https://mijn.conduction.nl/ with the workplace
sign-in on cloud.conduction.nl: "still missing the logo, and move all the
explaining text to the left to keep the login well as neat and tidy as the
workplace version."

The full-bleed sign-in (change sign-in-full-bleed) put the route's card head
("Met je e-mailadres" and its paragraph) and the "Nog geen account?" block in
the form card, so the card is a long column next to a sparse left side. The
workplace card holds only an eyebrow, a title, one short line, the two fields
and the button.

## What changes

- In the full-bleed layout with one way in, the route's card head (title and
  line) is left out: the page's eyebrow, title and intro already head the
  card.
- In the full-bleed layout the account help (`signInPage.accountHelp`) stands
  in the left column, under the panel's points, in the panel's light type,
  instead of under the form. Other layouts keep it under the form.
- mijn-conduction: the intro becomes the one short line "Voor klanten van
  Conduction." ("For Conduction clients.") and the reset link reads
  "Wachtwoord vergeten?" ("Forgot your password?"), on the password's label
  row as before.

## The logo

The lockup already draws the set's white emblem beside its light wordmark
since #4822 (`--nldesign-emblem-inverse-url`, thematiq's
`conduction-new-emblem-white.svg`). Measured 21 Dec 07:3xZ on
https://mijn.conduction.nl/: the served bundle `portaliq-site.js?v=1797811787`
was built at 00:09Z, before #4822 merged (00:44Z), and the page emits no
`--nldesign-emblem-inverse-url`, while the emblem file itself answers 200. The
logo therefore needs a release that carries #4822, not another change.
