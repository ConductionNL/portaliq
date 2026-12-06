# Proposal: a record head may carry a trail above it and links under the record

## Why
Board kvk/PtStatus draws "Mijn KVK > Mijn zaken > HR-2026-0412" above the case's head card and closes the page with
"Terug naar het overzicht". Mijn KVK shows no breadcrumb anywhere else in its own area (`ownAreaBreadcrumb: false`,
board kvk/PtHome), so the site's own trail cannot be switched on for this page alone, and the site's trail does not
know the open record's number.

## What changes
- `recordHeads[]` may carry `trail` (in-site links, at most 4) and `trailCurrent` (a template filled from the record,
  per language in `translations`; empty: the record's name), drawn as a breadcrumb `nav` above the head; and `foot`
  (in-site links), drawn outlined under the record's blocks.
- `--nldesign-website-record-trail-offset` (default 0) lets a set pull the trail into the page's top padding;
  `--nldesign-website-record-trail-font-size` (default 15px).
- Under record-cards the rows (trail, head, columns, foot) stand 24px apart (`--nldesign-website-record-row-gap`),
  the head's titles 10px.
- register 0.191.0, portal schema 0.81.0 (additive).

## Impact
Opt-in per portal: a head without the keys draws as before. Only mijn-kvk sets them.
