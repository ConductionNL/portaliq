# A portal may place notes in a row under the page

## Why

Board commonground/PtTickets draws three cards under the ticket box, side by
side across the full width: 'Storingen en onderhoud', 'Reactietijden' and
'Zelf oplossen'. A portal could only put such notes in the side column
(`place: aside`), which narrowed the ticket box to two thirds and stacked the
cards beside it.

## What changes

- A `blockNotes` entry may say `place: foot`: the note stands as a card in a
  row of cards under the page's blocks, as many side by side as fit (at least
  16rem each), one under the other on a phone. It is matched to the blocks on
  the page as a side-column note is, and draws the same way (title, text,
  link, live widgets, counts).
- `PortalBlockNotes` keeps `foot` as a place; the register schema allows it.
- A tab count reads its shape and the open tab's colours from tokens, and a
  tab may say `tone: warning` (board commonground/PtTickets: navy diamond on
  the open tab, yellow diamond on 'Wacht op jou'). `PortalBlockLayoutTabs`
  keeps that tone; mijn-commonground sets the diamond tokens.
- mijn-commonground moves its three ticket-page notes from the side column to
  that row, in the board's order.

## Impact

Generic: any portal's notes. Without `place: foot` nothing changes. Portal-level
fields on an installed portal: `portal.blockNotes`, `portal.blockLayout`, `portal.tokens` (a site reload applies it
since beta.19); the register must carry the new enum value (app upgrade runs
the register import).
