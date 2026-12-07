# Design: footer-one-ground

The colour moves, nothing else: `.ac-footer.pq-site__footer` gets the same
`--utrecht-page-footer-background-color` / `--tilburg-footer-background-color` the content band
had, and the content band becomes transparent. The band keeps its padding, its stripe (`::before`)
and any background image. The legal band keeps its own colour, so it stays a block of its own inside
the footer. The rule sits in a style query, as account-ground and the full-bleed band do, so a set
that has not opted in is untouched (Zuiddrecht, Baarn, La Frankendesk).
