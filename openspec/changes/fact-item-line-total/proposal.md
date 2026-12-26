# A contract line states its total

## Why
Board commonground/PtInvoices draws the contract's lines in "Je contract" as
"Licenties  420 × € 3,00 = € 1.260,00": the count, the price per unit and what
the line comes to. The own-facts widget (`nlOwnFacts`) wrote "420 x € 3,00",
so the client had to multiply to see where the monthly amount comes from.

## What changes
- A list fact (`itemLabel` with `itemCount` and `itemAmount`) writes an item
  whose count is not 1 as "<count> × <amount> = <total>", the total being
  count times amount rounded to whole cents, in the page language. A count of
  1 still writes the amount alone, and a count without an amount the count
  alone.
- The multiplication sign is "×", as the board writes it, instead of "x".
- The open change `facts-list-rows` is amended to the same wording.

## Out of scope
- No register, schema or site configuration change: mijn-commonground's
  "Je contract" already names the fields; only the generic widget's wording
  changes.
