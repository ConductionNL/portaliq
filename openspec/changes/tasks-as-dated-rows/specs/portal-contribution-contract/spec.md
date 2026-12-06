## ADDED Requirements

### Requirement: A tasks block may show its tasks as dated rows
A `tasks` block MAY declare `display: rows`. Each task then reads as a row in one panel: a date tile with its due day, the title with an optional badge, the text of its `textFields`, a meta line of its `subtitleFields` (each optionally worded by `subtitleFormats`) and, with `dueInLine`, the due day; and its button. The first row's button is the primary one. Without `display: rows` the block is unchanged.

#### Scenario: Fenna's request for the lease
- GIVEN mijn-kvk's tasks block with `display: rows`, `badgeSoon` "Wacht op jou" and `subtitleFormats` `{caseIdentifier: "Zaak {value}"}`
- AND an open request "Stuur het huurcontract van Marktplein 4 mee" on HR-2026-0431 (Nevenvestiging), due 10 December, today 6 December
- WHEN Fenna opens /mijn
- THEN the row shows the tile "10" over "dec", the badge "Wacht op jou" and the meta line "Zaak HR-2026-0431 · Nevenvestiging · uiterlijk 10 december"
- AND its button "Document toevoegen" is the primary button

#### Scenario: A task without a due day
- GIVEN the same block with `badgeLater` "Geen haast"
- WHEN a task has no due day
- THEN its tile shows "–" over "Geen datum" with a dashed border and the badge reads "Geen haast"

#### Scenario: Keys that do not fit are dropped
- GIVEN a block with `soonDays` 400, a `subtitleFormats` entry without `{value}` and a `textFields` entry the collection does not project
- WHEN the block is normalised
- THEN none of those keys is kept and the block still draws as dated rows
