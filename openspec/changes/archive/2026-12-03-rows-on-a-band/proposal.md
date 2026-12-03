# Proposal: rows-on-a-band

## Why

Board zuidwaard/PtStart draws Mijn Zuidwaard's welcome and its white sign-in card on a light band
that runs to the edges of the window. A grid page could only paint a full-width band through a
widget that brings its own band (a banner, link columns); a row of ordinary widgets always stood on
the page ground. This was the last open item of the PtStart notes (demo-portals 02:17Z (b),
demo-business-style 04:02Z).

## What changes

- A grid page body may name `bands`: `[{from, to, tone}]`. The rows from `from` up to `to` form a
  run of their own, painted edge to edge on the tone. One tone for now, `primary-light`
  (`--nldesign-color-primary-light`, which every set defines through the theme app).
- Only the main region draws a page's bands. A band without a range, or with a tone the site does
  not know, paints nothing.
- The register's `page` schema declares `body.bands` (page 0.9.0, register 0.143.0); CmsReader
  serves it beside `aside`.
- Example site `mijn-zuidwaard`: the start page (nl and en) paints rows 0 to 3 on `primary-light`.
