## ADDED Requirements

### Requirement: A page may paint rows on a band of the theme (REQ-ROB-001)

A grid page body MAY name `bands`, a list of `{from, to, tone}`. The site SHALL draw the main
region's widgets whose `gridY` lies from `from` up to (not including) `to` as one run, painted
from the left to the right edge of the window on the tone, with the widgets inside the page's
container. The only tone is `primary-light`, which paints the set's `--nldesign-color-primary-light`.
A band whose `from` and `to` are not whole numbers with `0 <= from < to`, or whose tone is
another value, SHALL paint nothing. Other regions SHALL NOT draw a page's bands. Without
`bands`, a page SHALL render as before.

#### Scenario: A start page's welcome on a light band
- **GIVEN** the start page of `mijn-zuidwaard` with `bands: [{from: 0, to: 4, tone: primary-light}]`
- **AND** the welcome on rows 0 to 3 and the sign-in card on rows 0 to 3 beside it
- **WHEN** a visitor opens the start page
- **THEN** the welcome and the card stand on a band of `--nldesign-color-primary-light` that reaches both edges of the window
- **AND** the services below row 4 stand on the page ground

#### Scenario: A band with a tone the site does not know
- **GIVEN** `bands: [{from: 0, to: 2, tone: red}]`
- **THEN** the page renders as without bands
