# A record reads in the reader's language

## Why

MijnOverheid (voorbeeld) read in English showed the case's status badge "In behandeling" and its term note in Dutch (demo-portals, 4 Dec 2026). The portal words its own texts per language (`translations` on heads and notes), but the words inside a record are the app's, and the app keeps one language per field.

## What changes

`PortalFieldProjector` reads a projected row in the reader's language from the row's own `portalTranslations`, which the app writes beside its fields (dossiq companion change `case-words-in-the-portals-language`). Generic: any app, any field the projection keeps, no portal configuration. The map never reaches the page.

## Decision (lane, Ruben offline)

The rule lives in the projector, so every surface that shows a record (lists, the record head, notes, cards) reads the same words, and the field whitelist stays the boundary: a translation can only replace a field the row already shows.
