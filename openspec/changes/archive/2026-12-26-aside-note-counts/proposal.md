# Aside note counts

## Why

Board conduction/PtTickets draws a side card 'Deze maand' beside the ticket
list: how many tickets the organisation reported this month and how many of
those are resolved. The portal's side-column notes only carry fixed words, so
the site could not show a figure taken from the rows on the page.

## What changes

- A side-column note (`blockNotes[]`, `place: aside`) MAY name `counts`: a map
  from a placeholder name to `{where?: {field, in}, since?: {field, period:
  month}}`. `{name}` in the note's text becomes the number of the note's
  collection rows loaded on the page that match: `where.field` is one of
  `where.in`, and `since.field` falls in the current calendar month.
- While those rows are unknown (no block of the collection on screen, still
  loading, failed) the note is not drawn: it never shows a zero it cannot
  vouch for.
- `PortalBlockNotes` keeps well-formed counts and drops a malformed one; the
  register schema documents `counts`.
- mijn-conduction gets 'Deze maand' (Gemeld, Opgelost; en: This month,
  Reported, Resolved) as terms between 'Je afspraken' and the outage card.

## Not in this change

The board's 'Reactietijd' (average first response this month) and
'Tevredenheid' need figures pipelinq does not project to the portal yet. They
are left out rather than drawn with a value nobody measured.
