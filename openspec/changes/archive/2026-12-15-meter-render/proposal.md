# Meter render

## Why

Board conduction/PtTicket has an 'Afspraak' card: a bar for how far the agreed
term of the ticket has run, with "gepauzeerd" while the ticket waits on the
customer. Board conduction/PtTickets draws the same bar per row. pipelinq now
projects that as `agreement` on `clientRequests` (pipelinq#5257,
client-request-agreement). The portal has no column render that draws a bar.

## What changes

- A new column render kind `meter`, generic: the value is a number (0-100) or
  an object `{progress, paused?, state?}`. It draws a bar (`role="meter"`) with
  its words ("55%", "55%, gepauzeerd"), in the table (compact) and on the
  detail card. A paused or at-risk meter draws in the warning colour, a
  breached one in the error colour, a met one in the success colour; the words
  carry the state too.
- `CollectionColumnsNormaliser` accepts `meter`; anything else still reads `text`.
- A value that is no meter (absent, empty object, not a number) draws nothing,
  so a ticket without an agreement leaves the card and the cell empty.
