# Proposal: link-list-on-the-primary-colour

## Why

Board zuidwaard/PtStart (design-system #1328) draws the Mijn Zuidwaard start page with six
bordered cards under "Wil je iets regelen zonder in te loggen?", each a title, a chevron and a
line of explanation, and a dark card "Storing buiten kantoortijd?" on the primary colour with two
light actions. The live page (demo-business-style's 01:22Z note) shows six plain text blocks and
a plain block for the fault service. The cards are already possible as configuration
(`nlLinkList` with `display: card`, one link with its description). A card on the primary colour
is not: the link list knows `plain`, `card`, `tinted` and `accent`, and the only dark card is the
sign-in card, which can only sign in.

## What changes

- **`nlLinkList` `display: inverse`**: a card on the primary colour with light heading, intro,
  links and descriptions, the colours of the inverse sign-in card. Generic: any site may place it.
- **Example site `mijn-zuidwaard`**: the six start blocks become six `card` link lists, and
  "Storing buiten kantoortijd?" an `inverse` link list with "Bel 0800 000 0000" and "Storing
  melden", in Dutch and English.

## Out of scope (board gaps that are not configuration)

- PtHeader's utility bar and outlined "Offerte aanvragen" (portal shell).
- PtStart's light band behind the welcome and the sign-in card with e-mail link, DigiD and
  eHerkenning (the card offers one way in; the portal declares one demo way in).
- "Je afspraak of storing volgen zonder in te loggen" (klusnummer + postcode): no app answers a
  public lookup of a job yet; planninq would.

## Impact

Default unchanged: every other `display` value renders as before; an unknown value stays `plain`.
