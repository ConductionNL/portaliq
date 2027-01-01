# A usage line's note can count today's active users

## Why

The environment board (conduction/PtEnvironment) draws the users card with "141 actief vandaag" under its bar. Stackiq's `clientEnvironments` row already carries `usersActiveToday`, but the usage widget's notes could only fill `{used}`, `{contracted}`, `{left}` and `{percent}`, so no placement could say it. Story ConductionNL/portaliq#5242.

## What changes

- The users line of `nlOwnUsage` carries today's active users among its figures when the environment row has a count (`usersActiveToday`), written with the grouping of the page language.
- A note may name `{active}`. As with every figure, a note naming `{active}` is not drawn when the row has no such count.

## Impact

- `src/site/widgets/nlOwnUsage/usage.js` (`usageLines`, `filled`).
- `tests/usage-line-notes.spec.mjs`.
- No register, schema or placement change in this change; a placement opts in by writing `{active}` in its users note.
