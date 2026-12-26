# Overview strip card

## Why

Board conduction/PtHome draws a Strippenkaart card in the overview's right
column, between Volgende stap and Berichten: hours left over hours bought, a
bar, hours used and the date the card holds until. shillinq has served the
client's prepaid pools as `myStripCards` since shillinq#4154, but no site
widget drew a balance from data: `nlProgressBar` takes fixed props,
`nlOwnFacts` lists fields without a figure or a bar, and `nlOwnUsage` is
written for storage and seats against a contract. So the card was missing
(portaliq#5389).

## What changes

- A new signed-in widget `nlOwnBalance` draws one balance of the visitor's
  own record as a card: what is left over what was bought as a large figure,
  a bar, what was used and until when it holds, and an optional link. Which
  fields hold the figures (`valueField`, `totalField`, `untilField`) and the
  unit (`unit`, `units` per language) are placement configuration, so a
  prepaid credit or a quota is drawn the same way. Without a row whose total
  is a positive number it draws nothing, so the column closes up.
- mijn-conduction's overview places it in the aside between Volgende stap and
  Berichten, reading shillinq `myStripCards`.

No server change: a widget block's props are plain words
(`PortalNoteWidget`). No register version bump.

## Out of scope

The board's "Alle boekingen" link: the site has no bookings page yet. The
widget takes a `link` for it once there is one.
