# Design

Scoped CSS in `MijnHome.vue` only; no template, schema or config change. The side column's block notes
are child components, so their titles are reached with `:deep(h2)` under `.pq-mijn-home__closing-aside`.
Title fallbacks are Utrecht's `--utrecht-heading-3-font-size` / `-line-height`, the very variables the
`utrecht-heading-3` class reads, so a theme without the new tokens computes the same values as today.
The tint edge uses the tint colour, so it adds the board's 1px without a visible line.
