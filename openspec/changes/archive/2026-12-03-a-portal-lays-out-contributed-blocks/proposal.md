# Proposal: a-portal-lays-out-contributed-blocks

## Why

Board rijkshuisstijl/PtCase (design-system #1320) draws the ministry's case page with the steps as
bars across the top, the facts, documents and history in a main column, and a side column with the
term, who sees the case and the resident's rights. Live on MijnOverheid (voorbeeld), dossiq's case
page drew one long column under dossiq's own headings ("Gegevens", "Stukken", "Wat er is gebeurd").
The page is dossiq's contribution and generic across portals, so the layout belongs to the portal.

## What changes

- Portal `blockLayout` (register 0.154.0, portal 0.50.0): per contributed block (type, collection,
  optional app and page) a display, a heading per language and a place (`top`, `main`, `aside`).
- The contribution page draws its blocks in parts: one part that draws as before when nothing is
  placed; otherwise top across the width, then main beside an aside column (one column on narrow
  screens).
- `blockNotes` entries may name the block `type` and stand `aside`, as a section with a heading; a
  multi-line text reads as a list.
- The steps as bars read `--nldesign-component-step-bar-{done,current,todo}-color` with their former
  colours as fallback; a portal sets them through its `tokens`.
- Site `mijnoverheid-voorbeeld` uses all of it for its case page.

## Out of scope

- The term card ("Dag 28 van 42") and "Wie ziet deze zaak" of the board: they need case data on the
  page that no block draws yet; a next change.
- The head card's status badge, intro line and the "Vraag stellen" / "Verzoek aanvullen" buttons.
