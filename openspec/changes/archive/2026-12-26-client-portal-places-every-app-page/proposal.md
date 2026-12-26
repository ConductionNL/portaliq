# Proposal: client portal places every app page

## Why

The coordinator's run of the Conduction demo (15 Dec 2026, env-portal-data-r5): Fatima signs
in on Mijn Conduction and the main menu shows a raw "Stackiq" item next to Overzicht, Tickets,
Documenten, Berichten, Omgeving and Team. stackiq contributes six client pages (one per listable
collection). The site's own `residentMenu.groups` place two of them (`clientEnvironments`,
`clientMaintenance`). The site appends every page its layout does not name in a group under
the app's name, so nothing becomes unreachable. The other four (service checks, availability,
back-ups, changes and incidents) landed under "Stackiq".

The four pages are parts of the environment page on the design boards, not menu items. The site
definition must say so. Mijn Conduction and Mijn commonground.nu already leave 38 pages out, and
the projection kept only the first 40, so the list had no room.

## What changes

- `mijn-conduction` and `mijn-commonground` leave stackiq's four other client pages out of the menu.
- The projection of `residentMenu.leaveOut` keeps up to 60 names instead of 40.
- The rule that unplaced pages are appended stays: it is what keeps a page reachable on a portal
  whose layout does not know a newly installed app.

## Impact

- `lib/Service/Cms/PortalResidentMenu.php`, `lib/Settings/sites/mijn-conduction.json`,
  `lib/Settings/sites/mijn-commonground.json`.
- Specs: site-resident-menu (the limit).
