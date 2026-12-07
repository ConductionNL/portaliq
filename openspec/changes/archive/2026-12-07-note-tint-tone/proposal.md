# Proposal: a side-column note may stand on the tint

## Why
Board kvk/PtStatus closes its side column with "Wat andere organisaties nu doen": a card on the light accent tint, its
border in the same colour, a 15px sentence and a link. Among record cards every side-column note is a white card, so
the portal cannot draw this one without a way to say "this note stands on the tint".

## What changes
- `blockNotes[].tone`: `plain` (the default, a card like the blocks beside it) or `tint`. The server keeps `tint`
  with or without a record and drops any other value; the site keeps it on the shaped and the filled note and marks
  the note `pq-block-note--tint`.
- Among record cards (`--nldesign-website-record-cards: on`) a tint note takes the set's aside tint
  (`--nldesign-website-account-aside-tint`, border width `--nldesign-website-account-aside-tint-border-width`, the
  tokens the kvk set already sets for board kvk/PtHome), a 10px gap and a 15/300/1.5 sentence with a 15/500 link:
  `--nldesign-website-note-tint-gap`, `-font-size`, `-font-weight`, `-line-height`, `-link-weight`, board values as
  fallbacks.
- register 0.199.0, portal schema 0.89.0 (additive).
- mijn-kvk adds the note "Wat andere organisaties nu doen" (tint) under "Behandeld door", with its link to the site's
  start page.

## Impact
Opt-in per note: no other site sets `tone`, so every other portal's notes project byte-identically and draw as
before. Zuiddrecht is untouched.

## Decisions to confirm
- The board's link "Wat je verder regelt als starter" points at `#`; the note links to the Mijn KVK site's start page
  (`/`), the only public in-site page that fits. A starters page can replace the route in config.
