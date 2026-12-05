# Proposal: form-task-list

## Why

Board frankendesk/PtForm (Mijn Lindenmark, 'Verhuizing doorgeven') draws a form in parts with
the parts as a task list beside the form: the form's name, '2 van 4 onderdelen klaar', every
part numbered with its state as a tag (Klaar, Bezig, Nog doen) and 'Controleren en indienen'
last as 'Daarna'; the part itself in a card beside it under 'Onderdeel 3 van 4'. The form
renderer only knows the NL Design System progress list above the form (REQ-SMF-010), so
portaliq#3583 shipped the move form with that list (demo-portals' 5 Dec NOTE: 'the aside with
Bezig/Nog doen tags' left open).

## What changes

- A portal form binding may declare `progress: tasks` (default `steps`). The render carries it
  as `settings.progress`.
- With `tasks`, a form with steps shows an aside with the task list (the page above already
  carries the form's name as its heading), and the
  part in a card beside it, headed 'Onderdeel n van m' and the part's title. Below 64rem the
  aside stands above the card. A finished part opens again from the list; 'Volgende stap' goes
  on from there.
- Mijn Lindenmark's move form declares `progress: tasks`.

Out of scope (left open, own change): fields locked to register values with a source line
('Uit het bevolkingsregister, bijgewerkt …'), the fr/de words of the form layer
(site-french-and-german).
