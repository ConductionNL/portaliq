# Proposal: list-beside-open-record

## Why

Board commonground/PtTickets draws the numbered ticket list and the opened ticket side by side, so a client can move between tickets without losing the list. The tickets page of mijn-commonground opens a ticket on its own page and the list disappears. `place: aside` puts a list in the side column always, also with nothing open, and the tickets page's detail block already uses that column.

## What changes

- A `collection` entry of `blockLayout` may set `besideRecord: true`. It is kept only as a real true, only on a collection block, and dropped on every other block type.
- While a record is open on the page, a block with `besideRecord` stands in the side column. With nothing open it stays where it is.
- mijn-commonground's tickets list sets the option.
- On a phone the columns stack: the opened ticket comes first and the list follows it.

## Out of scope

The list shape itself (PR #5370) and the signed-in render check on the sandbox stack.
