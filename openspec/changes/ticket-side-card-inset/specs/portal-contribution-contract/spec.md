## ADDED Requirements

### Requirement: A side note may carry its own inset

A note in `blockNotes` placed in the side column MAY say `inset`: one to four lengths in px or rem, as CSS padding. The side card SHALL then use that inset; a note without `inset`, or with any other value, SHALL keep the set's inset (`--nldesign-website-note-aside-padding`). No other CSS SHALL pass through `inset`.

#### Scenario: The ticket side cards draw 24 px
- **GIVEN** portal `mijn-conduction` whose three side cards beside the tickets list carry `inset: 24px`, and whose set inset is 20 px
- **WHEN** a client employee opens the tickets list
- **THEN** "Storing? Bel direct.", "Je afspraken" and "Deze maand" have 24 px inner spacing, as board conduction/PtTickets draws them, and the side cards of other pages keep 20 px
- @e2e exclude covered in part by tests/block-note-inset.spec.mjs 'a side note keeps a plain inset' and "mijn-conduction's three ticket side cards draw 24 px" (node): the note keeps its inset and the site declares it on the three cards; the drawn padding is measured with the board, not asserted here

#### Scenario: A value that is not a length is ignored
- **GIVEN** a side note with `inset: "24px; background: red"`
- **WHEN** the page is drawn
- **THEN** the note carries no inset and the card keeps the set's inset
- @e2e exclude covered by tests/block-note-inset.spec.mjs 'only one to four px or rem lengths are an inset' (node)
