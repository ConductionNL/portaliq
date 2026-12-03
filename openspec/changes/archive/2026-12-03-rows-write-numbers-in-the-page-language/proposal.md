# Proposal: rows-write-numbers-in-the-page-language

## Why

Board vaartveld/MyOverview draws "Laatste cijfers" as rows: the subject, and
the grade on the right as "6,9". A collection block with `display: rows`
writes a number field as JavaScript prints it, so a Dutch page reads "6.9".
The table display already writes the page's decimal comma, so a pupil saw
"6,9" in the old table and "6.9" in the rows that replace it
(learniq pupil-overview-holds-only-what-the-board-shows). The guardian
overview's "Laatste cijfers" (wilgenboom) has the same rows and the same flaw.

## What changes

- A dated row (`display: rows`) writes a number in its status and sub line in
  the page's language: "6,9" in Dutch, "6.9" in English. A value label still
  wins, text stays text, and without a page language the number stays as
  stored.

## Impact

- `src/site/components/mijn/displays.js` (`localText`, `dateRows` takes the
  locale), `DateRows.vue` hands it its locale.
- No server change, no manifest key: every portal and contributing app gets it.
