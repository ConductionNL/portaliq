# A note in the open message may carry a mark

## Why
Board kvk/PtMessages draws a 20 px petrol shield before the safety note in the open message
("Dit bericht staat alleen in Mijn KVK ..."). The split inbox (inbox-split) draws the note as text
only, so the shield is missing and the text starts 31 px too far left.

## What changes
- `inboxSplit.detailNoteIconPath` (portal schema 0.77.0, register 0.185.0): an optional SVG path on a
  24 px grid. PortalShell passes it only when it is an SVG path (letters of the path grammar, digits,
  separators); anything else becomes ''.
- InboxPage draws it before the note, aria-hidden, 20 px, in the primary colour, 12 px before the text.
- mijn-kvk.json sets the shield-check path.

## Impact
Generic and opt-in: a portal without the key draws the note as before.
