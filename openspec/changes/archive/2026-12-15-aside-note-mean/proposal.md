# A side-column note may show the mean of a number of its rows

## Why

Board conduction/PtTickets "Deze maand" reads "Tevredenheid 4,8". pipelinq
projects each ticket's `satisfaction` (1-5, pipelinq#5264); a count can only
count rows or, since aside-note-average-duration, average a duration.

## What changes

- A count may carry `mean: {field}`: its placeholder reads the mean of the
  field's numbers over the count's rows, one decimal in the page language
  ("4,8" nl, "4.8" en), '–' when no row holds a number. PortalBlockNotes keeps
  a well-formed `mean`; the register documents it.
- mijn-conduction "Deze maand" gets "Tevredenheid | {satisfaction}" (en "Satisfaction").
