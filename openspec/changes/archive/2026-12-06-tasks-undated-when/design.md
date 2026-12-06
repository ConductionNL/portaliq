# Design
- The decision is made where the due day is read (`taskRows` in rows.js), so the date tile, the meta line, the badge
  and the sort order all follow from an empty `due` with the code that already handles a task without a due day.
- Matching on a projected field keeps the option generic (any collection, any field); it is not tied to a schema.
- Server side `SchoolBlockKeys::datedRowKeys` keeps the key, like the other dated-row keys.
