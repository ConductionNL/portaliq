---
kind: code
depends_on: []
---

# Proposal: a-row-may-carry-a-line-above-its-title

## Why

Board vaartveld/MyOverview draws "Huiswerk en toetsen" as rows: above each
title a muted line with the day it is due and the subject ("Vandaag ·
Nederlands", "Vrijdag 2 okt · Economie"), and on the right a pill with where
the pupil's own work stands ("Open", "Ingeleverd", "Te laat ingeleverd").

A `display: rows` block can draw the title, a line under it and a toned pill,
but not a line above the title. Its pill reads the collection's words for a
value; a status that comes from a lookup (her own submission per assignment)
is no field of the collection, so it has no words and read as the stored
code ("submitted").

## What changes

- `display: rows` takes `overlineDateField` and `overlineFields`: a muted
  line above the title, the date as a day in words ("Vandaag" on today,
  else "Vrijdag 2 okt", with the year when it is not this year's), then the
  fields joined by a dot.
- `display: rows` and `cards` take `statusLabels`: the words of each stored
  status value, for a status the collection gives no words for. The
  contributing app translates them; `statusTones` stays keyed on the stored
  value, so the tone is the same in every language.
- The server keeps both keys under the same rules as the other display keys
  (projected fields only, a lookup's name counts as projected; at most 20
  labels of at most 80 characters).

Generic: no procedure, no school words in code. learniq uses it for the
pupil's homework on Mijn Zuiddrecht.
