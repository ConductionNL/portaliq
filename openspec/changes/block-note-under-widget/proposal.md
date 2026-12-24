# A note under a block may draw its live widget

## Why

Board conduction/PtEnvironment shows 'Opslag' (612 GB van 1 TB) and
'Gebruikers' (212 van 250 licenties) under the environment, before the
availability and the apps. stackiq already projects `storageUsedBytes` and
`usersTotal` on `clientEnvironments`, and the portal has the `nlOwnUsage`
widget that draws both. But a note under a contributed block only drew its
words: the widget a note names showed in the side column and in the row under
the page, never under the block itself.

## What changes

- The contribution page draws the live widgets of a note under a block, under
  its title and above its text, through the same free-widget mount the side
  column and the foot row use. No server change: `PortalBlockNotes` already
  keeps a note's widget whatever its place.
- mijn-conduction places 'Opslag en gebruikers' under the environment with
  `nlOwnUsage` over stackiq `clientEnvironments`, with the board's line
  'Back-ups tellen niet mee. Meer nodig? Vraag het aan via een ticket.'

## Not in this change

- The contracted figures ('van 1 TB', 'van 250 licenties'): they belong to the
  client's shillinq subscription, which projects no storage or licence field
  yet (`contractApp` / `storageField` / `licencesField` stay empty, so each line
  reads the number in use only, never a made-up limit, REQ-CES-011).
- Two separate cards side by side: `nlOwnUsage` draws storage and users as two
  rows of one card.
