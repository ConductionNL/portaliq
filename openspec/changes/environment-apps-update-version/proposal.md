# Environment apps read 'geen' when no newer release exists

The Beschikbaar column of the environment's Apps table names the release to update to. Today it repeats the store's newest version, so a current app shows its own installed version twice.

- `AppStoreLines::marked` adds `updateVersion` to each app line: the store release only when newer than the installed one, else null.
- A `format: lines` column may carry `emptyText`, the word shown for a line without a value. Each portal words it through its own texts.
- mijn-conduction gets English texts for the table.

ADRs followed: 004, 007, 017, 022. Tracking: ConductionNL/portaliq#5241.
