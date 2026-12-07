# Design: record-cards

- Generic, named by what it does: a record page's blocks as cards. Nothing in code names KVK; the KVK words live in
  `lib/Settings/sites/mijn-kvk.json` (texts, recordHeads, blockLayout, blockNotes).
- A style query, as header-one-ground and footer-one-ground: the set that defines the token opts in, every other set
  keeps the old rules because the query does not match.
- Scope: `.pq-contribution-page:has(> .pq-record__head--titled)`, a page that shows one record under its own head.
  List pages and the overview are untouched.
- The cards read the account panel tokens a set already defines for its own area (kvk: #fff, 1px #d9d9d9, radius 0,
  padding 24), so the case page matches the overview's cards without new colour tokens.
- Not in this change: a vertical step list with square markers, the checklist look of the tasks, a two-column fact
  list, the appointment and "Hoort bij" cards and the breadcrumb. They follow once this is measured.
