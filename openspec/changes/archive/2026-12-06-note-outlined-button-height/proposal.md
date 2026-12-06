# The outlined button of a note may have a height of its own

## Why
Board kvk/PtStart draws the "Hulp nodig?" ghost buttons 48 px high (44 px content and a 2 px edge)
and the outlined "Bedrijf inschrijven" on the subtle "Nog geen account?" note 44 px high. The note
draws every button at `--nldesign-website-block-button-height` (48 px in the kvk set), so the
outlined button is 4 px too tall and compdiff reads it as a card (1 high, 1 medium on kvk-PtStart).

Board kvk/PtCompany writes "Werkzame personen: 3 (jijzelf en 2 medewerkers)"; mijn-kvk's
detailsRecord shows the bare figure, which compdiff reads as a number, not a meta line (1 high).

## What changes
- NlNote: the button on the subtle ground reads `--nldesign-website-block-button-outlined-height`,
  falling back to `--nldesign-website-block-button-height` and then 44 px. Without the new token
  nothing changes.
- mijn-kvk.json: the Onderneming row "Werkzame personen" reads `{employees} (eigenaar meegeteld)`
  (KVK counts the owner among the people working).

## Impact
Generic and opt-in: a set that does not declare the new token draws the note as before. The kvk set
(thematiq) declares 44 px.
