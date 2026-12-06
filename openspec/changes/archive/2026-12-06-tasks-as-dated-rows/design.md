# Design

- Generic, opt-in: `display: rows` on a `tasks` block. Without it nothing changes.
- `SchoolBlockKeys::tasksKeys` accepts `rows` beside `highlight`, keeps the highlight's keys and adds `datedRowKeys()`: projected `textFields`, `subtitleFormats` only for kept subtitle fields and only with `{value}`, `soonDays` 1 to 365, the two badge texts (at most 60 characters).
- `datedTaskParts()` (plain module, node-tested) computes the tile (day number and short month, or "–" and "No date"), the text (list values joined by a space), the meta line (formatted subtitle fields, then "no later than {date}" with `dueInLine`) and the badge: `badgeSoon` (warning tone) when due within `soonDays` or overdue, else `badgeLater` (info tone); a task without a due day takes `badgeLater`.
- The first row's button is the primary button, the others secondary, as the board draws it.
- Square by default (`--nldesign-website-account-panel-radius` falls back to 0); no coloured edges.
