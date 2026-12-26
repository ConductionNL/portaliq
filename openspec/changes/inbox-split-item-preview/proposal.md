# A split inbox may show the start of each conversation's text

## Why

Board conduction/PtMessages lists every conversation with a third line under
the subject: the start of its text on one line, cut off with an ellipsis
("Hoi Fatima, hierbij het draaiboek voor 18 december."). The split inbox showed
only the sender, the subject and the record, so a reader had to open each
conversation to see what it was about (portaliq#5225, PtMessages point 2).

## What changes

- A portal's `inboxSplit` may set `itemPreview` to `true`; anything else draws
  no preview, as before.
- With it, each listed conversation shows a line under its subject with the
  start of its shown text: on one line, list marks dropped, at most 160
  characters, cut off by the row with an ellipsis where room runs out.
- A conversation without text draws no preview line.
- mijn-conduction sets `itemPreview: true`.

## Impact

Generic: any portal with a split inbox. Without the option nothing changes.
No new API; the text is already in each listed message. Register 0.262.0,
schema `portal` 0.145.0.
