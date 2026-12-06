# Proposal: some tasks may show without a date

## Why
A request record always carries a term (dossiq's `aanvullingsverzoek` requires `hersteltermijn`), but some requests
are not urgent to the resident: choosing how you want your post is a preference, not a deadline. The KvK board
`kvk-PtHome` draws that task with a dashed "–" / "Geen datum" tile and the "Geen haast" badge; live it showed
"5 jan" and "uiterlijk 5 januari", one high flag in compdiff.

## What changes
- A `tasks` block with `display: rows` MAY declare `undatedWhen: {field, in}`: a row whose projected `field` value is
  listed in `in` shows no date (tile "–" / "No date", no due day in the meta line, the later badge) and sorts after
  the dated rows.
- The normaliser keeps it only when `field` is projected by the collection and `in` holds non-empty strings (max 20).
- mijn-kvk sets `undatedWhen: {field: "kind", in: ["verduidelijking"]}`.

## Impact
Opt-in; without the key every block is unchanged. No other site declares it.
