# A row's sub line may name a day only when it is today or tomorrow

## Why

Board commonground/PtStart lists ticket T-2026-0412 as "Joris werkt eraan ·
vandaag antwoord": the line says the answer comes today. The sub line could
already write a day as "vandaag" or "gisteren" (`:relative`), but any other day
then reads as "25 december", and the board never draws "25 december antwoord"
for a ticket whose answer is due later (T-2026-0420 reads "Joris werkt eraan").

## What changes

- A place in a row's sub line MAY end in `:soon`: a day that is today or
  tomorrow reads as the page language's word ("vandaag", "morgen"; "today",
  "tomorrow"). Any other day, or no day, leaves the part of the sub line that
  names it out, as for any empty place.
- mijn-commonground's open tickets on PtStart: the sub line of a ticket in hand
  reads "{reference} · {handlerName} werkt eraan · {agreement.dueAt:soon}
  antwoord", in English "{reference} · {handlerName} is on it · answer
  {agreement.dueAt:soon}".

The day comes from `agreement.dueAt`, the ticket's SLA deadline that pipelinq
adds to the client-safe agreement summary (pipelinq, ticket schema 1.30.0).
Until a pipelinq release carries it, the part is left out and the line reads as
before. No register change in portaliq.
