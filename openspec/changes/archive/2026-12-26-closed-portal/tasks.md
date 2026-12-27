# Tasks

- [x] T01 `ClosedPortal`: whether a portal is closed and which routes stay public (statement route, in-site links of the footer menus).
- [x] T02 `PublicContentGate`: a closed portal refuses a caller without a session (401 `authentication_required`) on every content read; `ContentController` menus, pages and page answer the public part instead.
- [x] T03 `PortalShell` projects `closed`; the register schema documents it; the site opens the own area at `/` on a closed portal.
- [x] T04 mijn-conduction and mijn-commonground set `closed: true`.
- [x] T05 Render signed out (`/`, a client route, `/toegankelijkheid`, the reset path) on both portals after the release.
  Checked on the reference stack by rc-2 and rc-3 on 26 Dec 2026 (PR #5314): `/`, a client route, the content API refusal and the full-page sign-in. The reset path and the bare address on the portal's own host name were not rendered; they need a stack on the real host names.
- [x] T06 The bare address stays bare: `replaceRoute` changes only the route on screen when the address names no route (`namesNoRoute`) and the move is into the own area of a portal without a public start (`keepsStartAddress`); tests in site-address and client-portal-chrome.
- [x] T07 The site shows a closed portal's signed-out sign-in as the whole page: no header, hero or footer region, the split filling the viewport, and a row in the page with the languages and the legal links.
- [x] T08 A split sign-in panel may name `motif: "hex-wave"` (PortalSignInText keeps only that value); SignInPage mounts nextcloud-vue's mountHexWave behind the panel on demand; mijn-conduction names it.
- [x] T09 A closed portal paints once: `SiteShell` inlines `closed` in the page config; the site reads the session first, holds a quiet ground (`closedBootHold`) until site, session, route and the sign-in chunks are in, and skips glossary, contributions and editing-context for a signed-out visitor (read after sign-in instead).
- [x] T10 The full-page sign-in's foot row takes the footer column that links the statement besides the legal links (`signInFootLinks`), so a portal whose Toegankelijkheid and Privacy live in a footer column (mijn-commonground) keeps them on its sign-in; test in site-accessibility-statement.
- [x] T09b The quiet ground stands from the first frame: `SiteShell` names `closedGround` (`panel` for a full-bleed sign-in, `ground` otherwise), `templates/site.php` puts it on `<html>` as `pq-closed-boot--<ground>` and keeps the skip link off screen until focused before any sheet loads; `site-theme.css` paints the document in it until the sign-in or the signed-in page has drawn.
