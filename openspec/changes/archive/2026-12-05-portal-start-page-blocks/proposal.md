# Portal start page blocks

## Why

The redrawn Mijn KVK start board (design-system kvk/PtStart, #1380) puts one content column and
one left edge under the header, square cards, task tiles with a line of text each and two blocks
("Nog geen account?", "Hulp nodig?") under them. The site widgets could not draw that: the task
list is one card of rows, a note has no ground and no buttons, a list has bullets only, the
sign-in card's note cannot end in a link, and the band's room and the grid's gaps are literals.

## What changes

Generic options, each with today's behaviour as its default:

- `nlList` `display: checks`: a tick in the primary colour before each line.
- `nlQuickTasks` `look: tiles` and a `text` per task: a square tile per task, its name and a
  chevron on one line, its text under it.
- `nlNote` `tone: subtle | inverse` and `buttons`: a block on the subtle ground or the primary
  colour with buttons under the text (outlined, or ghost on the primary colour).
- `nlSignIn` `noteLink`: a link after the card's note; set tokens for the card's padding, the gap
  between its parts and a rule above the note.
- Set tokens for the band's room above and under its rows, the grid gap and the stack gap.
- `nlLink` `chevron`: a small chevron before the link's text, in the link's colour.
- The paragraph block reads the set's website measures for a lead before the Utrecht tokens, so a
  set that names both (kvk) gets its website lead on the site (the title: portal-start-measures).
- The sign-in card's intro text and button radius as set tokens; its note link stays on the note's line.

Configuration: the `mijn-kvk` example site's start page uses them (band rows 0-3, aside 440/48).
The KVK measures are tokens of the kvk set in thematiq, not literals here.

## Impact

`src/site/widgets/{nlList,nlQuickTasks,nlNote,nlSignIn}`, `src/site/components/WidgetGrid.vue`,
`lib/Settings/sites/mijn-kvk.json`. Every other portal renders as before.
