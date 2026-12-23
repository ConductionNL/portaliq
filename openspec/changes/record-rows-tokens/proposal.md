# Record rows tokens

## Why

Board conduction/PtTicket draws a ticket's "Details" as rows with a 120px label
column, the label 11px IBM Plex Mono in capitals with 0.08em between letters in
cobalt, the value 14px of weight 500, rows 10 apart and no rule between them.
The site drew the same facts with a bold 16px label in a column of at least
8rem and a grey rule under every row, and no set could change that: only the
pairs look (detail-facts-as-pairs) took tokens.

## What changes

- The rows look of `DescriptionList` (every fact list that is not `pairs`)
  takes thirteen `--nldesign-website-record-rows-*` tokens: the label column's
  min and max width, the gap, the row padding, the rule width, the label's
  face, size, capitals, letter spacing, weight and colour, and the value's
  size and weight. Each falls back to today's value, so a set without them
  looks the same.
- mijn-conduction's portal tokens carry the board's values.

No server change. Portal-level field an installed portal needs: `tokens`
(the thirteen `--nldesign-website-record-rows-*` entries of mijn-conduction).
