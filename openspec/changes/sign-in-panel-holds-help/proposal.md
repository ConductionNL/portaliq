# Sign-in panel holds the help

## Why

Ruben, 21 Dec 2026: mijn.commonground.nu should sign in as neatly as
mijn.conduction.nl, which keeps only the form in its card since
sign-in-workplace-card. The Commonground card still carries the route's head
("Met je e-mailadres" and who gets an account) and the "Nog geen account?"
block, so it is a long column next to the yellow panel. Both cards also keep
about 70 px of empty space under the Inloggen button: the list of ways in
keeps its 32 px bottom margin inside the card's 40 px padding.

## What changes

- A split panel may write `holds: "help"`. Then the card keeps only the
  page's eyebrow, title and line, the fields and the button, as in the
  full-bleed layout. The one way in's title and line, and the account help,
  stand in the panel under the points, in the panel's type colour. With more
  than one way in each way keeps its card title and only the account help
  moves.
- On a phone such a panel stands under the form, so the fields come first.
- The split form card ends just under its last block: the last child keeps no
  bottom margin, so the card's padding is the only space under the button.
  No fixed height.
- mijn-commonground writes `holds: "help"` (nl and en) and the one short line
  "Voor gebruikers van DAWO." ("For DAWO users.").
- PortalSignInText passes `holds` through, only with the value `help`.

## Boards

commonground/PtSignIn and conduction/PtSignIn in ConductionNL/design-system.
