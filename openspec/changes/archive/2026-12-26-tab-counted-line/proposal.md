# Tab counted line

## Why

Board conduction/PtTickets writes a counted line under the title of the
tickets page, over the tabs: "3 open. 1 wacht op je antwoord." The page head
only carries fixed words (`pageHeads` lede), so the site wrote a static
sentence there and the counts stood only beside the tab labels.

## What changes

- A tab of a collection table (`blockLayout[].tabs.items[]`) MAY carry
  `sentence` (per language in `sentences`), with `{count}` for the number of
  loaded rows the tab holds.
- Over the tabs the site writes one line: the sentence of every tab that has
  one and holds at least one row, in the tabs' order. A tab holding no row
  leaves its sentence out; with none left there is no line.
- `PortalBlockLayoutTabs` keeps `sentence` and `sentences`; the register
  schema documents them.
- mijn-conduction words its Open and Wacht op jou tabs and drops the static
  lede of the tickets page head, so the counted line stands in its place.

## Not in this change

The board's tail "Alles binnen de afgesproken tijd." needs a measured SLA
state per ticket that pipelinq does not project to the portal yet.
