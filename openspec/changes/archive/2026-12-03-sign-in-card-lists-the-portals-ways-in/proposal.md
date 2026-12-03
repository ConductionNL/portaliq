# Proposal: sign-in-card-lists-the-portals-ways-in

## Why

Board [zuidwaard/PtStart](https://identity.conduction.nl/screens/board?id=zuidwaard/PtStart)
(design-system #1333) draws the sign-in card on Mijn Zuidwaard's start page with the portal's
ways in on the card itself: an e-mail field with "Stuur mij een inloglink", a thin "of" line,
and a one-click card "Inloggen als Wilma Brands, de voorbeeldklant, Dijkweg 14 in Zuiddrecht".
The `nlSignIn` card offers one button today, which leads to the sign-in page when a portal
has several ways in. Both ways already exist (sign-in-with-an-email-link,
demo-sign-in-beside-the-account); only the card cannot show them.

## What Changes

- The `nlSignIn` card takes `listWays`, the kinds of way in it lists itself, in order
  (`email-link`, `example-resident`, any portal mode). It lists only the portal's own ways
  of those kinds: the e-mail link as its form, any other way as a card with its label, its
  hint and a DEMO mark on a demo way, an "of" line between them. Empty keeps the one button;
  a signed-in visitor gets the one button to their own area.
- The grid hands the card each way's mode, the e-mail form's portal API path and a demo
  way's card lines. A way whose address is not a path in this site is still not listed.
- Mijn Zuidwaard (example site `mijn-zuidwaard`) declares the `email-link` mode and its start
  card lists the e-mail link and the example client, with the board's note, in Dutch and
  English. The instance switch stays the administrator's (`email_link_signin`).

## Not in this change

- The light band behind the start page's first row (board PtStart): a layout option for a
  row of grid widgets, its own change.
- Wilma Brands' account is a demo account (`identityType` `dev`): the form answers the same
  sentence for every address and sends her no link, as the board's note says.
