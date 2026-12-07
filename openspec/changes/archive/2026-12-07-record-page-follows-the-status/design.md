# Design: record-page-follows-the-status

- `createCollectionLoader().follow(collection)`: a quiet read. It counts as a
  read (a later `load` still wins), never sets `loading`, and writes the rows only
  when the answer is a list. It does nothing while a load of that collection runs.
- `ContributionPage` injects `siteCaseRefreshSeconds` (already provided by the
  site shell for `CitizenCase`) and starts an interval on mount when the page is a
  record page and has no `initialData` (tests and server-rendered pages read once).
  It stops on unmount.
- `StepsBlock` watches `recordRevisionOf(record)`; for the same record id a changed
  revision calls `refreshRecordAnswer`, which replaces the answer only with a good
  one. A changed record id still takes the normal load with its skeleton.
- No server change: the collection read and `fetchSteps` already answer the
  current state.
