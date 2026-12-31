# Delta for client-environment-status

## MODIFIED Requirements

### Requirement: A usage line may carry a note under its bar

The usage widget (`nlOwnUsage`) MAY take `notes`, keyed by line (`storage`,
`users`), each `{note, notes?, warning?, warnings?, warns?}`. A line with a
note SHALL draw it under its bar, read in the page language (`notes[language]`
before `note`), with `{used}`, `{contracted}`, `{left}` and `{percent}` filled
from the line's own figures, and on the users line `{active}` filled from the
environment's count of today's active users (`usersActiveToday`). While the line is in the warning tone and a
warning text is given, the line SHALL draw the warning text instead and SHALL
NOT draw the "Almost full" chip. A note that names a figure the line does not
have SHALL NOT be drawn. A line whose notes say `warns: false` SHALL NOT take
the warning tone.

#### Scenario: Board commonground/PtStart
@e2e exclude rendered signed in on a local stack; the node spec covers the lines
- GIVEN 1,84 TB of 2 TB storage and 412 of 420 licences in use
- WHEN Sanne opens the overview in Dutch
- THEN storage shows 92% with "Bijna vol. Breid je opslag uit, of ruim oude versies op." under its bar and no chip
- AND users shows 98% with "8 licenties vrij. Het aantal mag elke maand anders zijn." under its bar, not in the warning tone

#### Scenario: No contract, no made-up number
@e2e exclude covered by tests/usage-line-notes.spec.mjs
- GIVEN an environment without a contracted figure
- WHEN the widget draws the users line with the note "{left} licenties vrij"
- THEN the line shows the number in use and no note

#### Scenario: Board conduction/PtEnvironment, active users today
@e2e exclude covered by tests/usage-line-notes.spec.mjs
- GIVEN an environment with 212 users of 250 licences and 141 users active today
- WHEN the users line's note is "{active} actief vandaag"
- THEN the users card shows "141 actief vandaag" under its bar

#### Scenario: No count of active users, no note
@e2e exclude covered by tests/usage-line-notes.spec.mjs
- GIVEN an environment row without `usersActiveToday`
- WHEN the users line's note is "{active} actief vandaag"
- THEN the line shows no note
