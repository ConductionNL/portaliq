# A record's appointments as a card in the side column

## Why

Board kvk/PtStatus draws, in the case page's side column, the appointment the applicant has with the
organisation: a date tile (the month over the day), the appointment's title, one line of when and where,
and a badge saying whether it has been. The portal can place blocks and notes, but nothing draws a
record's appointments, and the notes are filled from the record, which an appointment is not part of.

## What changes

- A collection may declare `appointments: {label, provider}`, shaped exactly like `documents` and
  `timeline`; dossiq declares it on "Mijn zaken" (dossiq#8814).
- `GET /portal/api/collections/{register}/{schema}/{id}/appointments` → `{label, appointments}`, each
  `{title, location, start, end}`, proven the same way as the steps and the history (a foreign or absent
  id is one 404 and the provider is never asked).
- An `appointments` block, placed by `blockLayout` like every other block. `AppointmentsBlock` draws the
  date tile, the title, the line "30 november, 11.00 uur · KVK-kantoor Utrecht, balie 2" and the badge
  "Geweest" / "Gepland". A record without appointments draws no card at all.
- A side-column note may stand ABOVE the blocks placed there (`at: top`), so a portal can order the
  side column (kvk: Termijn, then Afspraak, then Behandeld door). Without `at` a note stands under them,
  where every note stood.

## Impact

Generic: every portal gets the block and the ordering key; both are opt-in, and a portal that declares
neither is byte-identical (proven per site). KvK switches them on in `mijn-kvk.json`.
