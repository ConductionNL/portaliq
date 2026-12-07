# Design

- D1. `appointments` is a record block like `steps`, not a note: its data comes from the app per record,
  not from the open record's fields, and notes are filled from the record.
- D2. The shape is held in `AppointmentsProviderMethod::appointments()`: a row without a title or a
  start is dropped (an appointment is a named moment), lines are trimmed to one line, at most 10 come
  through.
- D3. The card's own tokens (`--nldesign-website-appointment-*`) default to the board's values; the
  colours fall back to the set's tokens (the done colour for the month strip, the heading colour for the
  day, the success badge for "Geweest"), so a set that words those already needs no new values.
- D4. `at: top` rather than a free order: the side column has blocks and notes from two declarations, and
  one word ("above the blocks") covers every board we have without a second ordering system.
