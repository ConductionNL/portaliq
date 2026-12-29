# The start page's "Open tickets" matches board commonground/PtStart

## Why

Rendered signed in as Sanne de Vries (Gemeente Noorderwaard) on mijn-commonground for portaliq#5266, the start page's "Open tickets" block showed two things board commonground/PtStart does not have:

- the counted line pipelinq declares for its tickets table, "4 open. 1 wacht op je antwoord. 1 ticket buiten de afgesproken tijd.", above the three rows;
- a second link under the rows, "Bekijk alle verzoeken van je organisatie", next to the "Alle tickets" link the block already draws beside its heading.

Both stayed Dutch on the English page, because they come from pipelinq's Dutch collection words. The board shows the heading, "Alle tickets" and the rows only.

## What changes

- A collection block whose heading links on (`headLink`) draws no second "see all" link under its rows. The heading's link already leads to all of them.
- A block may declare an empty `lead` list to say no counted line, in place of its collection's. mijn-commonground's "Open tickets" does.

## Impact

- `src/site/pages/collections/ContributionPage.vue`: the condition of the "see all" link.
- `lib/Contribution/BlockLead.php`: an empty `lead` list stays on the block instead of being dropped, so the page sees it.
- `lib/Settings/sites/mijn-commonground.json`: `"lead": []` on the overview's tickets block.
- The tickets page itself keeps its counted line; only the start page's block changes.
