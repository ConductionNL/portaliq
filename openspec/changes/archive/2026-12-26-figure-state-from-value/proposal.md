# Figure state from value

## Why

Board commonground/PtStart puts a state chip over every key figure that says
what the value means: "Alles werkt" in green over the availability, "412
actief" over the users, "Bijna vol" in orange over the storage, "8 aan" in
blue over the apps. A figure's `state` was fixed text, so it could not follow
the value: a portal had to choose between a chip that is sometimes wrong and
no chip at all.

## What changes

- A figure MAY carry `stateRules`: an ordered list (at most four) of rules,
  each with a `state` (per language in `states`), an optional `from` (the
  lowest number it holds for, inclusive), an optional `below` (the number it
  stops at, exclusive) and an optional `tone` (`ok`, `info`, `warn`, `bad`).
- The site picks the first rule whose bounds hold the figure's number (the
  count, the folded `mean`/`sum`, or the first row's field, a list as its
  length), fills `{value}` with the shown value and colours the chip by its
  tone. Without a matching rule the fixed `state` stands; an empty figure
  shows no state, as before.
- `PortalFigureStateRules` keeps `stateRules` in a fixed shape;
  `PortalOverviewFigures` keeps them on the figure; the register schema
  documents them. Tone colours are theme tokens with the board's colours as
  fallbacks (`--nldesign-website-account-figure-state-<tone>-*`).
- mijn-commonground: availability ("Alles werkt" from 99,5%, "Verstoord"
  from 95%, else "Storing"), users ("{value} actief") and apps ("{value} aan")
  take rules.

## Not in this change

Storage "Bijna vol" needs the storage as a share of the quota; the
environment carries bytes used only, so the storage figure keeps no rule
until stackiq exposes the quota or a percentage.
