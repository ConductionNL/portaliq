# Aside note: the next planned maintenance

## Why

Board commonground/PtTickets draws one side-column card "Storingen en onderhoud"
with two live lines: the state of the client's own environment ("Geen storing,
alle diensten werken") and the next planned maintenance ("Gepland: za 20 dec
02.00 uur, update naar 33.0.2, 10 minuten."). aside-note-widget lets a note draw
one live widget, which covers the first line. The second line had no widget and
the note only linked to the environment page.

## What changes

- A new public site widget `nlOwnMaintenance` (group mijn, signed in): the next
  planned window of the visitor's own environment in one line, from stackiq's
  `clientMaintenance` collection (`maintenanceWindow`: startsAt, endsAt, status,
  changes, downtimeMinutes, title). Words in nl, en, fr, de.
- A note's `widget` may also be a list of at most three widgets, drawn in order
  (client and server; register schema documents it).
- mijn-commonground's note 'Storingen en onderhoud' draws `nlOwnHealth` then
  `nlOwnMaintenance`.

## Out of scope

- Moving maintenance from the portal: the existing /onderhoud-verplaatsen form.
- A stackiq change: the collection and its fields already exist.
