# Design

`SignInPage.vue` gets `textOwnRow(way)`: `blocks.length > 0 && !hasMark(way)`. The card's line renders inside the title's `<div>` when false (as before) and as a sibling after `.pq-signin__card-head` when true.

The CSS needs no change: `.pq-signin--with-blocks .pq-signin__card` has `gap: 0` and the head and its div are `display: contents` without a mark, so the line's box, its 10px top margin and its font rules (descendant selectors on `.pq-signin__card-text`) stay the same.

Generic: any portal whose sign-in page carries blocks. Mijn KVK (`lib/Settings/sites/mijn-kvk.json`) is the first.
