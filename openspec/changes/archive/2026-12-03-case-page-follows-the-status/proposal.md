# Proposal: case-page-follows-the-status

## Why

A resident or business that keeps its case page open should see the status
move when the handler moves it (the KVK movie cuts between the clerk in Dossiq
and the business on Mijn KVK). The case page read the case once.

## What

- Portal setting `caseRefreshSeconds` (integer, default 0 = read once), served in
  the site payload and provided by the site shell.
- The case page (`CitizenCase`) reads the case again every N seconds (at least 5),
  in place: no loading state, skipped while the tab is hidden or the resident is
  typing, sending, confirming or has a case action open; a failed read keeps
  what the page shows.
- KVK configures it: `mijn-kvk` sets `caseRefreshSeconds: 15`. Other portals keep 0.
