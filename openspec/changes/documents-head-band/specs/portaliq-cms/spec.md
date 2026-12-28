## MODIFIED Requirements

### Requirement: A page may paint rows on a band of the theme (REQ-ROB-001)

A grid page body MAY name `bands`, a list of `{from, to, tone}`. The site SHALL draw the main
region's widgets whose `gridY` lies from `from` up to (not including) `to` as one run, painted
from the left to the right edge of the window on the tone, with the widgets inside the page's
container. The tone `primary-light` paints the set's `--nldesign-color-primary-light`; the tone
`split` paints the window's left half on `--nldesign-website-band-split-start` and its right half
on `--nldesign-website-band-split-end`, each falling back to `--nldesign-color-primary-light`; the
tone `surface` paints `--nldesign-website-band-surface`, falling back to the page's surface colour,
and draws a rule of `--nldesign-website-band-surface-rule` under the band.
A band whose `from` and `to` are not whole numbers with `0 <= from < to`, or whose tone is
another value, SHALL paint nothing. Other regions SHALL NOT draw a page's bands. Without
`bands`, a page SHALL render as before.

#### Scenario: A start page's welcome on a light band
- **GIVEN** the start page of `mijn-zuidwaard` with `bands: [{from: 0, to: 4, tone: primary-light}]`
- **AND** the welcome on rows 0 to 3 and the sign-in card on rows 0 to 3 beside it
- **WHEN** a visitor opens the start page
- **THEN** the welcome and the card stand on a band of `--nldesign-color-primary-light` that reaches both edges of the window
- **AND** the services below row 4 stand on the page ground

#### Scenario: The sign-in band in two halves
- **GIVEN** the start page of `mijn-commonground` with `bands: [{from: 0, to: 4, tone: split}]` and the portal tokens `--nldesign-website-band-split-start` yellow and `--nldesign-website-band-split-end` blue (board commonground/PtSignIn)
- **WHEN** a visitor opens the start page
- **THEN** the dark card stands on yellow reaching the left edge of the window and the sign-in card on blue reaching the right edge

#### Scenario: The documents head on a white band
- **GIVEN** the documents page of `mijn-conduction` with `bands: [{from: 0, to: 2, tone: surface}]` (board conduction/PtDocuments)
- **WHEN** a signed-in client opens the page at 1440 px
- **THEN** the eyebrow, heading and lead stand on a white band that reaches both edges of the window, with a rule under it
- **AND** the folders and the document cards below row 2 stand on the page ground
- @e2e exclude covered by tests/site-grid.spec.mjs 'a head band may stand on the surface tone' (node); the colours are the set's tokens, checked by the 1440 px render on the story

#### Scenario: A band with a tone the site does not know
- **GIVEN** `bands: [{from: 0, to: 2, tone: red}]`
- **THEN** the page renders as without bands
- @e2e exclude covered by tests/site-grid.spec.mjs 'a page names its row bands; a band without a range or a known tone is left out' (node)
