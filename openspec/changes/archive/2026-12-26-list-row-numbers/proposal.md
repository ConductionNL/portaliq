# List row numbers

## Why

Board commonground/PtStart leads every row of "Open tickets" with its place
(1, 2, 3) in a small diamond badge: navy for a ticket in progress, yellow for
the one that waits on the client. A collection block drawn as a list had no
such lead, so the rows started with their title.

## What changes

- A list's `rows` (overview block or blockLayout entry) MAY carry
  `numbered: true`. Each row then leads with its place in the list, in a
  badge in the row's status tone (`statusTones`; `warning` stands out).
- The badge's shape and colours are theme tokens
  (`--nldesign-website-collection-list-number-radius`, `-clip-path`,
  `-warning-background`, `-warning-color`); the default is a round badge in
  the primary colour. mijn-commonground sets the diamond (its own shape,
  never the Conduction hexagon).
- `PortalBlockLayoutRows` keeps `numbered` only as `true`; the register
  schema documents it on both `rows` definitions.
- mijn-commonground numbers its Open tickets.
