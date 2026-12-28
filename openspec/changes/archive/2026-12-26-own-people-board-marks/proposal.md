# Own people board marks

## Why

Board conduction/PtHome draws "Je team bij Conduction" as a card: a 16px bold
head, each person's initials in a hexagon (36 by 41), the first person (the
consultant) in the primary colour and the others in its light tint, name over
role in 14 and 13px, and the service hours under a rule with a small green
hexagon before them. The `nlOwnPeople` widget draws the heading at the theme's
level-2 size, a square or round mark in one colour, and a plain line under the
list.

## What changes

- The heading MAY take its size, weight, letter spacing and space under it from
  `--nldesign-website-own-people-title-*` tokens; without them it keeps the
  theme's level-2 look.
- The initials mark MAY be taller than wide
  (`--nldesign-website-own-people-initials-block-size`, falls back to the size),
  and the first person's mark MAY take its own colours
  (`--nldesign-website-own-people-lead-initials-background` / `-color`, falling
  back to the ordinary mark).
- Name, role and action MAY take their own sizes (`-name-`, `-role-`,
  `-action-font-size`).
- The line under the list MAY stand under a rule with a small mark before it
  (`-note-border`, `-note-padding-block-start`, `-note-margin-block-start`,
  `-note-gap`, `-note-mark-display|size|block-size|clip-path|color`). Without
  tokens it is the plain muted line it is today.
- mijn-conduction sets these tokens to the board's measures (hexagon, Conduction
  only; commonground keeps its diamond).

## Portal-level fields on an installed portal

`tokens` (26 new `--nldesign-website-own-people-*` entries on mijn-conduction).
A site reload does not apply portal-level fields; the laptop PUTs `tokens` until
portal-reload-settings-1220 lands.
