# A row's sub line may say when the record last changed, relative to today

## Why

Board commonground/PtStart lists the open tickets with a line under each:
"T-2026-0418 · wacht op jouw akkoord sinds gisteren" for a ticket that waits
on the client, "T-2026-0412 · Joris werkt eraan" for one in hand. The sub line
could name the ticket's own fields and per status a sentence of its own, but
not when the ticket last changed (the record's `@self.updated`, which pipelinq
already hands out), and a day always read as "22 december", never "gisteren".

## What changes

- A place in a row's sub line MAY name a member of the record's envelope,
  `{@self.updated}`, as a path into `@self`.
- A place MAY end in `:relative`: a day that is today or yesterday then reads
  as the page language's word ("vandaag", "gisteren"; "today", "yesterday"),
  any other day as the sub line already writes it ("10 december").
- mijn-commonground's open tickets on PtStart: "{reference} · {handlerName}
  werkt eraan", a new ticket "{reference} · vraag van {reporterName}", a ticket
  that waits on the client "{reference} · wacht op jouw akkoord sinds
  {@self.updated:relative}", with the English sentences beside them.

No register change: the sentences are free text the row normaliser keeps.
