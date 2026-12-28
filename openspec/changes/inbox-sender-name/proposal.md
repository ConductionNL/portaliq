# The split inbox names a sender without the role

## Why

Board conduction/PtMessages lists each conversation under the sender's name
("Noor de Vries") in a filled hexagon with that name's initials ("NV").
pipelinq writes the sender as "Name, role" (`portalSender`, "Noor de Vries,
consultant"), so mijn-conduction's inbox showed the role in the list and
built the initials from the first and last word of the whole text: "NC" for
Noor de Vries. The hexagon was also drawn in a 36 by 36 square with its sides
cut in, so it read as a squeezed square, not as the board's hexagon.

## What changes

- A sender written as "Name, role" heads a listed conversation with the name
  only, and its badge carries the initials of the name.
- The hexagonal badge takes the board's proportions: 36 by 41 pixels in the
  list and 40 by 46 beside the open text, filled to its edges.
- Senders without a comma are unchanged.

## Impact

- `src/site/pages/inbox/inbox.js`: `senderName()`, used by `senderInitials()`
  and `listSender()`.
- `css/site-theme.css`: the hex badge sizes.
- Only mijn-conduction sets `itemHead` and `itemAvatar` today.

Story: ConductionNL/portaliq#5225 (point 6 of the PtMessages comparison).
