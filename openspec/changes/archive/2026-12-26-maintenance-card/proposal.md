# Maintenance card

## Why

Board commonground/PtStart draws the next update as a dark card in the aside:
the eyebrow "Volgende update", the title "Nextcloud 33.0.2, zaterdag 20
december, 02.00 uur", what it means ("Je omgeving is 10 minuten niet
bereikbaar. Je testomgeving kreeg de update al: kijk of je koppelingen nog
werken.") and two buttons, "Wat verandert er" and "Verplaatsen". The
`nlOwnMaintenance` widget only writes one line ("Gepland: ...").

## What changes

- `nlOwnMaintenance` MAY take `display: "card"` and `actions` (`{label,
  labels?, href}` each, a site path or an http(s) address; the first is the
  main button). The card draws the heading as an eyebrow, the window's subject
  (`Nextcloud {version}` for a core update, else its title) and its moment
  written out as the title, and what it means: the downtime
  (`downtimeMinutes`) and, once `testedOnTestEnvironmentAt` has passed, that
  the test environment already had it. Without a planned window the card keeps
  the calm line.
- The card's colours come from `--nldesign-website-own-maintenance-card-*`
  tokens; padding and radius are the overview card's own. A widget that draws
  its own surface (`pq-own-surface`) leaves the overview card bare.
- mijn-commonground uses the card with "Wat verandert er" (to its environments)
  and "Verplaatsen" (to `/onderhoud-verplaatsen`), English in `texts.en`, and
  the board's navy, yellow and white through its tokens.

## Portal-level fields on an installed portal

`tokens` (nine new `--nldesign-website-own-maintenance-card-*` entries) and
`texts.en` ("Volgende update"); the overview block's props change too. A site
reload applies them since beta.19.
