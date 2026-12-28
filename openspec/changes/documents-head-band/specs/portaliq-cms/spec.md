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

## ADDED Requirements

### Requirement: A link list may draw its heading as an eyebrow, an icon before each link and a note under its links

A link list (`nlLinkList`) MAY name a `headingLook`, a `linkIcon` and a `note`. With
`headingLook: eyebrow` the site SHALL draw the heading as a small uppercase line over the list;
any other value, or none, SHALL draw the heading as before. With `linkIcon: folder` the site SHALL
draw a folder icon before each link, hidden from screen readers; an unknown name or none SHALL draw
no icon. A `note` SHALL be drawn under the links after a rule, also on the page without
JavaScript. Without these props a link list SHALL render as before.

#### Scenario: The documents folders as board PtDocuments draws them
- **GIVEN** the six mijn-conduction documents pages, whose folders list names `headingLook: eyebrow`, `linkIcon: folder` and the note "Mis je een document? Vraag het via een ticket, we zetten het hier neer." (in English "Missing a document? Ask for it with a ticket and we put it here.")
- **WHEN** a signed-in client opens a documents page
- **THEN** "Mappen" stands as an eyebrow over the folders, each folder has a folder icon, and the note stands under the folders after a rule (board conduction/PtDocuments)
- @e2e exclude covered by tests/link-list-look.spec.mjs 'every mijn-conduction documents page draws its folders as the board does' (node); the look is checked by the 1440 px render on the story

#### Scenario: An unknown look or icon falls back
- **GIVEN** a link list with `headingLook: banner` and `linkIcon: rocket`
- **WHEN** the site draws it
- **THEN** the heading is drawn as a heading and no icon is drawn
- @e2e exclude covered by tests/link-list-look.spec.mjs 'an unknown look draws the heading and an unknown icon draws none' (node)

#### Scenario: The note on the page without JavaScript
- **GIVEN** a link list with a note
- **WHEN** the plain page draws it
- **THEN** the note stands under the links
- @e2e exclude covered by tests/Unit/Service/Cms/PlainTextBlocksTest.php::testLinksBlockKeepsTheNoteUnderTheLinks (phpunit)
