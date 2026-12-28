# A list's status chips speak the page language

## Why

On mijn-commonground's English start page, the "Open tickets" chips stayed Dutch: "Wacht op je reactie", "In behandeling", "Ontvangen". Found while rendering board commonground/PtStart for portaliq#5266. The list already reads `statusLabels` from the block's `rows`, merged with `rows.translations.<lang>`, but the server's row projection (`PortalBlockLayoutRows`) dropped `statusLabels`, so a site could not give the chips its own words.

## What changes

- `PortalBlockLayoutRows` keeps `statusLabels` (a word per stored status, at most 60 characters), at the top of `rows` and inside each language of `rows.translations`.
- mijn-commonground's "Open tickets" block gives the English words.

## Impact

- `lib/Service/Cms/PortalBlockLayoutRows.php`, `lib/Settings/sites/mijn-commonground.json`.
