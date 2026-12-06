# A tasks block may show its tasks as dated rows

## Why
Board kvk/PtHome lists "Wat moet je regelen" as one white panel of rows: a date tile ("10 / DEC", or a dashed "– / Geen datum"), the task's title with a badge ("Wacht op jou", "Geen haast"), the request's text, a meta line ("Zaak HR-2026-0431 · Nevenvestiging · uiterlijk 10 december") and a button per row. The tasks block only knows action rows and the highlight card, so compdiff flags the whole block (board 1164x295 at 138,465) as missing.

## What changes
- Tasks block `display: rows` with the keys `textFields`, `subtitleFormats` (`{field: "Zaak {value}"}`), `soonDays` (1 to 365, default 14), `badgeSoon`, `badgeLater`, beside the existing `subtitleFields`, `buttonLabel`, `buttonLabelField` and `dueInLine`.
- The panel takes the existing own-area panel tokens; the date tile `--nldesign-website-account-task-date-size` / `-height` and the row gap `--nldesign-website-account-task-row-gap`, each with a neutral fallback.
- mijn-kvk declares its tasks block with `display: rows`. Every other portal keeps today's blocks: the display is opt-in.
