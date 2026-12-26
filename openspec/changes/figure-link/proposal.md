# Proposal: figure-link

## Why

The boards conduction/PtHome and commonground/PtStart draw every key figure as a link to the page that holds its rows: one click on "4 open tickets" opens the tickets. Portaliq draws the figures as plain cards.

## What changes

- A figure may declare `href`, a path in the site. The projector keeps it only when it is a path (one leading `/`, no whitespace or backslash); `javascript:`, another site and `//host` are dropped.
- The figures block draws a figure with a link as one link: the label, stretched over the whole card, with a visible focus ring from tokens. A figure without a link reads as before.
- mijn-conduction and mijn-commonground set `href` on each figure. The tickets figure opens the tickets page the sites already link to, `/mijn/pipelinq/organisationRequests`.
- Register 0.263.0, portal schema 0.146.0.

## Out of scope

Links on the other overview blocks, and links that leave the site.
