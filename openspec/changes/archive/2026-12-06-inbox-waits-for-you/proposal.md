# The inbox list marks a message the sender waits on you for

## Why
Board kvk/PtMessages marks "We hebben nog een document nodig voor Marktplein 4" with a "Wacht op jou"
badge in the list. A message has no way to say the sender waits for the resident (kvk-PtMessages: 1 medium).

## What changes
- `portalMessage.waitsForYou` (boolean, default false; schema 0.11.0, register 0.189.0), set by the sender.
- The split inbox list shows "Wacht op jou" after the message's line, in the set's waiting-badge
  tokens (`--nldesign-website-account-task-badge-warning-*`, as on the own area's tasks).

## Impact
Only a message with the flag shows the badge.
