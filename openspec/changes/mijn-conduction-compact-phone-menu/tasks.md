## Tasks

- [x] 1. `headerTools.compactMenu` in the portal schema, `PortalShell::headerFlags` and `headerToolsOf`, passed only as true.
- [x] 2. HeaderTools draws the menu as an icon on the logo row on a phone when the flag is on (`css/site-theme.css`, THE COMPACT PHONE MENU).
- [x] 3. mijn-conduction asks for it in `lib/Settings/sites/mijn-conduction.json`.
- [x] 4. Compare the signed-in render at 390 px with board PtHomePhone (needs a signed-in stack). The render found the menu laid over the logo, because the full-width column of the Menu bar rule outranked the compact rule; the compact rule now places it in its own cell.
