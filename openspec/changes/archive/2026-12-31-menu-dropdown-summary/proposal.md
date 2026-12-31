# Resident menu: a counted line at the foot of a dropdown

## Why
Board conduction/PtChrome (design-system#1592) closes the header bar's Tickets flyout with a counted line, "3 open, 1 wacht op jou". The resident menu could count an item (`residentMenu.badges`) but had no place to say what the count means.

## What changes
- `residentMenu.summaries` (new, optional): per counted item (`app:page` with a count under `residentMenu.badges`), a text per language code (`texts`) with `{count}` for the item's counted rows, and named counts (`counts`), each a `where` over the same rows.
- `ResidentMenuSummaries` keeps it in shape: item names only, at most 10 items, texts under language codes, at most 5 named counts of plain values; `count` is reserved. `ResidentMenuBadges::where()` is reused. `PortalResidentMenu` projects it.
- The site builds the line from the rows the shell already loads for the badge, in the page language. The first summarised item of a dropdown with counted rows draws it; with no counted rows there is no line. `SiteMenu` draws it as the last row of the dropdown.
- mijn-conduction's Tickets reads "{count} open, {waiting} wachten op jou" / "{count} open, {waiting} waiting for you", with waiting the rows in status `awaiting_customer`.
- Register 0.269.0, portal schema 0.152.0.

## Impact
Additive. A portal without `summaries` is unchanged.

## Shipped
The code shipped through #5021 (merge commit 500fbab1, 30 Dec 2026); this change was written on #5499, which closed as superseded, and is archived from main. Its scenarios were checked against main: `ResidentMenuSummaries`, `withSummaries` and `summaryOf` in `src/site/lib/residentMenu.js`, and the Tickets summary in `lib/Settings/sites/mijn-conduction.json`. The register and schema versions above are the ones #5499 planned; #5021 shipped with its own.
