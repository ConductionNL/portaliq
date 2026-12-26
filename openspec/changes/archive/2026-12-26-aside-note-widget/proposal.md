# A side-column note may draw a live widget

## Why

Board commonground/PtTickets puts a card 'Storingen en onderhoud' beside the
tickets: the live state of the client's own environment ('Geen storing, alle
diensten werken'). A side-column note held only fixed words, so the portal
could not show that state on pipelinq's ticket page.

## What changes

- A `blockNotes` entry may name a `widget`: a public site widget by its key
  (`nl...`) and its props as plain values. In the side column the note draws
  it under its title, above its text, through the same free-widget mount a
  page grid uses. A note with a widget may leave out its text.
- `PortalBlockNotes` keeps the widget: a well-formed key and plain props
  (string, number, boolean under a plain name); anything else is dropped.
- mijn-commonground places 'Storingen en onderhoud' beside the tickets with
  `nlOwnHealth` (summary only, stackiq `clientEnvironmentChecks`) and a link
  to the environment page for planned maintenance.

## Impact

Generic: any portal's side-column note. Without `widget` nothing changes. The
widget reads through its own subject-scoped read, so the note shows only the
visitor's own environment. Planned maintenance as a live line needs a
stackiq collection of planned windows; until then the note links to the
environment page.
