# Tasks

- [x] T01 `ClosedPortal`: whether a portal is closed and which routes stay public (statement route, in-site links of the footer menus).
- [x] T02 `PublicContentGate`: a closed portal refuses a caller without a session (401 `authentication_required`) on every content read; `ContentController` menus, pages and page answer the public part instead.
- [x] T03 `PortalShell` projects `closed`; the register schema documents it; the site opens the own area at `/` on a closed portal.
- [x] T04 mijn-conduction and mijn-commonground set `closed: true`.
- [ ] T05 Render signed out (`/`, a client route, `/toegankelijkheid`, the reset path) on both portals after the release.
