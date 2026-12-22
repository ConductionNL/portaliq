# The facts block may carry a link beside its heading

## Why
Board commonground/PtStart draws "Contract en facturen" with "Bekijken" beside the heading, to the contract
page. The facts widget (`nlOwnFacts`) had a heading only; the apps card already had such a link.

## What changes
- `nlOwnFacts` takes `link: {label, labels?, href}`, href a path in the site, the same shape and checks as
  the apps card's link (`cardLink`): a link beside the heading that opens inside the site. Without it the
  heading stands alone, as before.
- mijn-commonground's "Contract en facturen": "Bekijken" / "View" to `/mijn/pipelinq/contracts`.
