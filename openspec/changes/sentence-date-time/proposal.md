# Proposal: sentence-date-time

## Summary
A row's sub-line sentence writes a date or a date-time as a day in words. A handover row that says who revealed an item cannot say when ("Fatima revealed a key at 09:48"). A place may now end in `:time` to add the time of day. A plain place keeps reading a date-time as a day, because existing blocks rely on that.

## Affected Projects
- [x] Project: `portaliq`: `src/site/components/mijn/displays.js`, `tests/sentence-date-time.spec.mjs`.

Source story: ConductionNL/keepiq#2456, found in the review of ConductionNL/keepiq#2724.
