# Design: header-one-ground

The colour moves, nothing else: `.ac-header.pq-site__header` gets the
`--tilburg-header-background-color` the lockup band (`.ac-header__navigation-main`) had, and that
band becomes transparent. The utility bar and the secondary navigation keep their own colours, so
they stay blocks of their own inside the header; the stripe pseudo-elements are untouched. The rule
sits in a style query, like footer-one-ground and account-ground, so a set that has not opted in is
untouched (Zuiddrecht, Baarn, La Frankendesk).
