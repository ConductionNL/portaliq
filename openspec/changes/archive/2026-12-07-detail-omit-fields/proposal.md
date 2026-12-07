# Proposal: a portal may leave fields out of a detail block

## Why
Board kvk/PtStatus shows the handling team once: under the handler's name in the side note "Behandeld door". The
case's `assignedGroupPublicName` is also a detail field, so giving KvK's team a public name would add a "Behandeld
door" pair to "Wat KVK heeft vastgelegd", which the board does not draw.

## What changes
- `blockLayout[].omit` on a `detail` block: a list of at most 20 field names the block leaves out. Names that are not
  field names and repeats are dropped; on another block type the key is dropped.
- register 0.197.0, portal schema 0.87.0 (additive).
- mijn-kvk omits `assignedGroupPublicName` from its case page's "Wat KVK heeft vastgelegd".

## Impact
Opt-in per layout entry: a detail block without `omit` shows every field, as before. Every other site's layout
projects byte-identically (checked against development); Zuiddrecht is untouched.
