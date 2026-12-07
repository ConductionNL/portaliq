# Proposal: resident-menu-in-the-header-bar

## Why

Board rijkshuisstijl/PtHeader draws the signed-in menu bar of MijnOverheid (voorbeeld) as the
resident menu itself: Overzicht, Berichtenbox with its unread count, Lopende zaken, Uw gegevens,
Instellingen. The site draws the website's header menu there (Home, Overzicht) and keeps the
resident menu in the side column of `/mijn` (REQ-SRM-001, REQ-SRM-002), so the portal cannot follow
its board (demo-portals NOTE, 3 Dec 2026 11:31Z).

## What changes

- A portal may set `residentMenu.inHeader: true` (portal schema 0.48.0, register 0.152.0). Once a
  resident is signed in, the header bar then holds the resident menu: each group one entry named
  by its title; a group of one item leads to it and keeps its count; a group of more opens its
  items as a dropdown and leads to the first. The side column stays empty, so every link is on
  the page once. Signed out, nothing changes.
- `PortalResidentMenu` projects `inHeader` only as `true`.
- MijnOverheid (voorbeeld) sets it.
- Without the key every portal behaves as before.
