# Design
- The normaliser (`PortalOverviewAside`) keeps `icon` only when it is a name (`^[A-Z][A-Za-z0-9]{1,48}$`); markup or arrays are dropped.
- `overviewAsideFor` passes the name on; `BlockNote` resolves it against `menuIcons.js` (path data, 24x24) and draws an `aria-hidden` svg in the title, which becomes a flex row.
- Board values (22px, gap 10, fill = title colour) are the token defaults, so the kvk set needs no token.
- Link target: the board's link has no page yet; mijn-kvk points it at the portal's start page `/` (decision to confirm).
