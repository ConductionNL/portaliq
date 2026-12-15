# A side-column note may show the mean time between two moments of its rows

## Why

Board conduction/PtTickets "Deze maand" reads "Reactietijd 1u 40": the mean time
from a ticket being reported to the organisation's first answer, this month.
aside-note-counts counts rows; it cannot average a duration. pipelinq now
projects `firstResponseAt` on `clientRequests` (pipelinq#5262/#5263).

## What changes

- A count in a note's `counts` may carry `average: {from, to}`: its placeholder
  then reads the mean time from `from` to `to` over the count's rows (its
  `where` and `since` still pick them), skipping rows without both moments or
  with `to` before `from`. Written as the board writes it: "35 min", "1u 40"
  (nl) / "1h 40", "2d 2u"; '–' when no row was measured.
- PortalBlockNotes keeps a well-formed `average`; a malformed one drops the count.
- mijn-conduction "Deze maand" gets "Reactietijd | {replyTime}" (en "Reply time").
