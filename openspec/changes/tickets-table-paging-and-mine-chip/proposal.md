# Tickets table paging and mine chip

## Why

Board conduction/PtTickets draws three things the tickets page of
mijn-conduction did not have: the counted line closes with "Alles binnen de
afgesproken tijd.", a chip "Gemeld door mij" beside the filters keeps the
tickets you reported yourself, and the table pages its rows with "1 tot 7 van
44 tickets" and the page numbers under it. pipelinq now projects the
agreement summary (`agreement.state`) and the reporter's name
(`reporterName`), so all three can be drawn from the rows the page already
loads.

## What changes

- `blockLayout[].tabs.clear` (`field`, `in`, `sentence`, `otherwise`, per
  language in `sentences`, `otherwises`) closes the counted line: `sentence`
  when no row of a tab with a sentence holds one of the flagged values,
  `otherwise` with `{count}` those rows when some do. `field` may name a field
  of a summary with one dot (`agreement.state`).
- A choice filter MAY carry `mine: true`. It draws as a chip that keeps the
  rows whose field holds the signed-in person's name, and releases on a
  second press. Without a name in the session the chip is not drawn.
- `blockLayout[].paging` (`size` 2 to 100, `line` per language in `lines`
  with `{from}`, `{to}`, `{total}`) pages a collection table client side.
  Choosing a tab, typing a search or choosing a filter goes back to page 1.
- PHP keeps the three keys in a fixed shape (`PortalBlockLayoutTabs`,
  `PortalBlockLayoutFilters`, new `PortalBlockLayoutPaging`); the register
  schema documents them.
- mijn-conduction asks for all three on its tickets table.

## Not in this change

Paging is client side over the rows the page loads; a server-side page for
very long lists is a later change.
