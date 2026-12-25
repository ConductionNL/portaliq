# Aside note within share

## Why

Board conduction/PtTickets draws 'Je afspraken' beside the ticket list: each
agreement with its target, a thin bar for how well it was met and a line under
it. The portal drew the rows (head, target, line under) but no bar, and had
no figure to fill one with.

## What changes

- A note count MAY carry `within: {from, to, minutes}`. `{name}` then becomes
  the whole percentage of the counted rows that hold both moments where `to`
  came at most `minutes` after `from` ("92%"), '–' when no row holds both.
- A line of a `rows` note MAY carry a fourth part after ` | `. When that part,
  filled, reads as a percentage from 0 to 100 it draws as a bar under the row
  head; otherwise no bar is drawn, so a share nobody measured never shows.
- `BlockNoteFigures` keeps a well-formed `within` and drops a malformed one;
  the register schema documents it.
- mijn-conduction: 'Eerste reactie' gets a bar for the share of this month's
  tickets answered within 4 hours.

## Not in this change

The board's bars for 'Oplossing P1', 'Oplossing P2' and 'Beschikbaarheid' and
the 'SLA Plus' chip need a resolved moment and an uptime figure pipelinq and
stackiq do not project to the portal yet. They stay rows without a bar.
