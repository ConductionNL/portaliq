# A portal may show its own area without a breadcrumb

## Why
The boards kvk/PtHome, PtStatus, PtMessages and PtCompany draw the signed-in Mijn KVK pages without a
breadcrumb: the signed-in tab bar in the header already says where you are. The site always drew a
trail on the own area ("Home > Mijn omgeving > Overzicht", or "Home > Inloggen" while the session is
still being read), so the overview started 40 px lower than the board and carried a link the board
does not have.

## What changes
- Generic: a portal record may say `ownAreaBreadcrumb: false`. The own area (signed in, and the sign-in
  step on its way there) then stands without a trail. Any other value, or no value, keeps today's trail.
- KVK configuration (lib/Settings/sites/mijn-kvk.json): `"ownAreaBreadcrumb": false`.

Portals without the key are unchanged.
