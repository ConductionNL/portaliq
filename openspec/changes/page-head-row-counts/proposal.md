# Proposal: page-head-row-counts

## Why
The board commonground/PtTickets titles the tickets page "4 open, 1 wacht op jou". A page head could fill its title from the first own row of a collection and say what holds for every row (`every`), but it could not count rows, so the page read "Tickets".

## What changes
- A page head row may carry `counts`: up to three rules `{field, values, as}`. The site counts the own rows of that collection whose `field` holds one of `values` and fills the placeholder `as` with the number.
- A count of nought sets nothing, so a sentence naming it is left out whole and the next template in `filledTitle` is tried ("3 open" when nothing waits on the client; the page label when nothing is open).
- mijn-commonground titles its tickets page `{openCount} open, {waitingCount} wacht op jou`, else `{openCount} open` (English: "waiting for you"), counting `clientRequests` by `status` as its Open and Wacht op jou tabs do.
- Register 0.236.0, portal schema 0.119.0 (main 0.234.0; 0.235.0 is held by portaliq#4924), so an installed portal imports `counts`.

## Impact
- `lib/Service/Cms/PortalHeadRows.php`, `src/site/lib/pageHead.js` (`listHeadOf` carries the filled title, which `ContributionPage` draws as its h1), `AccountArea.vue`, `ContributionPage.vue`, `lib/Settings/portaliq_register.json`, `lib/Settings/sites/mijn-commonground.json`.
- Portal-level field on an installed portal: `portal.pageHeads['pipelinq:organisationRequests']` (`filledTitle`, `rows`, `translations.en.filledTitle`).
