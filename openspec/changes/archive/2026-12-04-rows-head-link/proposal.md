# Proposal: rows-head-link

## Why

Board zuidwaard/PtProject draws the card "Geld en subsidie" with a link
"Facturen" beside its heading, to the client's invoices. The card is a
planninq rows block; the invoices are a shillinq page. A collection block
could lead to its own collection's page ("Bekijk alle ...") under its rows,
but not to another page, and not beside its heading.

## What changes

- A rows block may declare `headLink: {label, page, app?}`. The portal draws
  the label as a link beside the heading, to that page of that app (default:
  the block's own app), when the resident is offered it; a click stays in the
  site. Otherwise the heading stands alone.

## Impact

- `src/shared/openRecord.js` (`headLinkEntry`), `ContributionPage.vue`
  (`rowsProps` hands the link and its navigation), `DateRows.vue` (the head).
- No server change. Any contributing app may use it; planninq's client
  project page uses it for "Facturen".
