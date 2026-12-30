# List head on record pages

## Why

Board conduction/PtTickets draws "SUPPORT · Gemeente Zuiddrecht" over the
title Tickets and the buttons Exporteren and Nieuw ticket beside it. Mijn
Conduction declares exactly that in `pageHeads` (`pipelinq:organisationRequests`),
yet a fresh install drew none of it: Exporteren stood inside the list card and
Nieuw ticket as a second button under the card.

The cause: pipelinq's tickets page is a record page whose record's name is the
h1 (`record.heading: record`). The shell treats such a page as owning its
heading and leaves out its own title, eyebrow, lede and buttons. While no
record is open the page draws only a bare h1, so the portal's head was lost
on the list.

## What changes

- The shell hands a page that owns its heading the portal's head (`listHead`:
  eyebrow, lede, buttons). While the page lists, it draws that eyebrow over
  its title, the lede under it and the buttons beside it, as the shell does
  for every other page. Once a record is open, the record's own head stands
  as before.
- Those buttons count as the head's: the table draws no export button of its
  own and a form kept behind a button opens from the head only.
- No portal-level field changes: an installed portal that already carries the
  `pageHeads` entry shows the head after the release.
