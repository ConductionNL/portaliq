# Proposal: figure-share-as-value

## Why

Board commonground/PtStart shows the storage figure as "92%" with "van 2 TB opslag in gebruik" under it and a red "Bijna vol" chip. Since figure-measured-against a figure knows its share of the second source, but it can only use that share for a state rule; the figure itself still reads "1,84 TB". Story ConductionNL/portaliq#5086.

## What changes

- A figure that has an `against` source may set `shareAsValue: true`. Its value is then its number as a whole percentage of the other value, in the page language ("92%").
- Until the other value is known, or when it is zero, the figure keeps its own value.
- `PortalOverviewFigures` keeps `shareAsValue` only as `true` and only beside an `against`; register 0.251.0, portal schema 0.134.0 document it.
- mijn-commonground's Opslag figure sets it and reads "van {against} opslag in gebruik" under the value.

## Impact

- `src/site/components/mijn/figures.js`, `lib/Service/Cms/PortalFigureAgainst.php`, `lib/Settings/portaliq_register.json`, `lib/Settings/sites/mijn-commonground.json`.
- Portal-level field on an installed portal: `overview` (the figures block), applied by a site reload.
