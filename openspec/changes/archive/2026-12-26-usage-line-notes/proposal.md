# Usage line notes

## Why

Board commonground/PtStart draws "Opslag en gebruikers" as two meters: the
figure against the contract, a bar, and a note under each bar ("Bijna vol.
Breid je opslag uit, of ruim oude versies op.", "8 licenties vrij. Het aantal
mag elke maand anders zijn."). mijn-commonground's usage widget named no
contract, so it drew two plain rows without bars, and the widget had no way to
put a note under a line.

## What changes

- `nlOwnUsage` takes `notes`, per line key (`storage`, `users`):
  `{note, notes?, warning?, warnings?, warns?}`. The note is drawn under the
  line's bar in the page language, with `{used}`, `{contracted}`, `{left}` and
  `{percent}` filled from the line's own figures. While the line is almost
  full the warning text is drawn instead, and then stands in for the "Almost
  full" chip. A note that names a figure the line does not have is left out.
  `warns: false` keeps a line out of the warning tone (licences that may
  differ every month).
- mijn-commonground's usage widget reads the contracted storage and seats from
  shillinq's `subscriptions` (the same fields its figures read), so both lines
  become meters, and carries the board's notes. Its inline "Uitbreiden" link
  is dropped: the heading's "Uitbreiden" already leads to `/bestellen`.

No server change: a widget's props are a map of plain words
(`PortalNoteWidget`). No new portal-level field, no register version bump.
