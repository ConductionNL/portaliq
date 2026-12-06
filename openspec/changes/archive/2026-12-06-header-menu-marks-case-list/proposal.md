# Proposal: the resident menu in the header marks "Mijn zaken" on a case page

## Why
With `residentMenu.inHeader` the resident menu is a tab bar in the header (boards rijkshuisstijl/PtHeader,
kvk/PtHeader). The side menu marks "Mijn zaken" when a case opened from it is on screen (AccountArea `menuRoute`,
`menuCurrentRoute`), but the header bar compared the raw route: on `/mijn/dossiq/mijnZaken/<id>` no tab was current.
Board kvk/PtStatus draws "Mijn zaken" current; compdiff did not find the tab bar at all (1 high).

## What changes
- App's `menuRoute` passes the route through `menuCurrentRoute` (the side menu's rule) when the resident menu
  stands in the header. Without `inHeader` nothing changes.

## Impact
Portals with `residentMenu.inHeader: true` (mijn-kvk, mijn-lindenmark, mijnoverheid-voorbeeld) mark the cases tab on
a case page, as their side menu would. Zuiddrecht has no `inHeader` and is unchanged.
