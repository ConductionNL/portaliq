# Environment apps card

## Why

Board conduction/PtHome draws "Je omgeving" as a card: the heading, the
environment's line under it ("zuiddrecht.conduction.cloud · Nextcloud 31.0.4 ·
212 gebruikers"), "Alles over je omgeving" beside it, and per app a mark, its
name and use, its version and a state pill. mijn-conduction drew a detail
block of the environment record instead, which read "Kies een item." on
cloud while the record was missing. The apps already reach the site through
the `nlOwnApps` widget (mijn-commonground uses it), so the card is a display
of that widget.

## What changes

- `nlOwnApps` takes `display: card`, `lede` (one text or `{nl, en}`, `{field}`
  places from the environment row; a part whose field is empty is left out
  with its separator), `link` (`{label, labels?, href}`, a path in the site)
  and `empty` (one text or `{nl, en}`). As a card it keeps its frame and
  heading without apps and says the `empty` sentence.
- The mark's shape, size and colours are tokens
  (`--nldesign-website-own-apps-mark-*`); without them it is a plain square,
  so only a set that asks for it draws the hexagon.
- A widget block's props may hold a map of plain values and words (`link`,
  `lede`), not only plain values and lists; deeper maps are still dropped
  (`PortalNoteWidget`).
- mijn-conduction's overview draws Je omgeving as this card and sets the
  hexagon tokens.
