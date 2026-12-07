# A record trail's offset moves the page, and its line box is the board's

## Why
Board kvk/PtStatus: the trail stands 24px under the header, 20px tall, and the head card 24px under it. Live, the
head stood 4px lower (compdiff pageHeader titleY 302 vs 299). The set's `--nldesign-website-record-trail-offset`
(-24px) was a negative top margin on the trail, the first row of the page's grid. A grid row never shrinks below
0, so the 18px trail's row collapsed to 0 and the head sat at the row gap from the page's top instead of from the
trail's foot.

## What changes
Inside the record-cards opt-in only (`--nldesign-website-record-cards: on`):
- the offset is applied to the page (`margin-block-start` on the contribution page that has a trail), not the trail;
- the trail list gets `min-block-size: var(--nldesign-website-record-trail-min-height, 20px)`, the board's line
  box; like the other record-cards tokens it defaults to the board's value.

A set that does not opt in to record-cards (Zuiddrecht, every set but kvk) renders byte-for-byte as before.
