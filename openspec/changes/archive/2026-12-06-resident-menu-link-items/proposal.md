# A menu layout may place a plain link; the KVK portal draws its menu in the header

## Why
Board kvk/PtHeader (signed in) draws the Mijn KVK navigation as a tab bar in the header: Overzicht,
Mijn zaken, Berichten, Uittreksels, Mijn gegevens, Wijziging doorgeven. Two of those are not sections
of the signed-in area but ordinary site pages (an extract order page, the change form). A portal's
menu layout (`residentMenu.groups`) can only name sections and contributed pages, so those two tabs
could not be drawn. The KVK portal also still drew its menu beside the content, where the boards have
no side navigation.

## What changes
- Generic: an item in a `residentMenu.groups` group may be a plain link `{name, names?, link}` to an
  in-site route. The PHP projection keeps it (in-site routes only, name required), the site lays it out
  where it is declared and the header bar draws it like any one-item group.
- KVK configuration (lib/Settings/sites/mijn-kvk.json): `residentMenu.inHeader: true`,
  `actingForInHeader: true`, the six groups of the board, `leaveOut` for sections and contributed pages
  the board does not show, and a small published page `/uittreksel-bestellen` for the Uittreksels tab.

Portals without link items are unchanged.
